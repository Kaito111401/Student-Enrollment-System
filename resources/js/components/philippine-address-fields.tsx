import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { StudentDetailsData } from '@/components/student-details-fields';
import { useEffect, useRef, useState } from 'react';

type AddressData = Pick<
    StudentDetailsData,
    | 'student_address'
    | 'student_region'
    | 'student_province'
    | 'student_city'
    | 'student_barangay'
    | 'student_postal_code'
>;

type GeographicOption = {
    code: string;
    name: string;
};

type OptionState = {
    parentCode: string;
    options: GeographicOption[];
    loading: boolean;
    error: boolean;
};

const psgcApi = 'https://psgc.gitlab.io/api';
const postalApi = 'https://zip.jamesventura.dev/api';
const optionCache = new Map<string, Promise<GeographicOption[]>>();
const postalCodeCache = new Map<string, Promise<string | null>>();

function isGeographicOption(value: unknown): value is GeographicOption {
    return (
        typeof value === 'object' &&
        value !== null &&
        'code' in value &&
        typeof value.code === 'string' &&
        'name' in value &&
        typeof value.name === 'string'
    );
}

function getOptions(endpoint: string): Promise<GeographicOption[]> {
    const cached = optionCache.get(endpoint);
    if (cached) return cached;

    const request = fetch(`${psgcApi}/${endpoint}`)
        .then(async (response) => {
            if (!response.ok) throw new Error(`PSGC request failed with status ${response.status}`);

            const result: unknown = await response.json();
            if (!Array.isArray(result) || !result.every(isGeographicOption)) {
                throw new Error('PSGC returned an invalid address list.');
            }

            return result.sort((first, second) => first.name.localeCompare(second.name));
        })
        .catch((error: unknown) => {
            optionCache.delete(endpoint);
            throw error;
        });

    optionCache.set(endpoint, request);

    return request;
}

function normalizeLocationName(name: string): string {
    return name
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
        .replace(/^(city|municipality) of\s+/i, '')
        .replace(/\s+(city|municipality)$/i, '')
        .trim()
        .toLowerCase();
}

function isMunicipalityOption(value: unknown): value is GeographicOption {
    return isGeographicOption(value);
}

function isPostalRecord(value: unknown): value is { postal: string | null } {
    return (
        typeof value === 'object' &&
        value !== null &&
        'postal' in value &&
        (typeof value.postal === 'string' || value.postal === null)
    );
}

function getDefaultPostalCode(region: string, province: string, city: string): Promise<string | null> {
    const cacheKey = `${region}:${province}:${city}`;
    const cached = postalCodeCache.get(cacheKey);
    if (cached) return cached;

    const request = (async () => {
        const provinceName = region === 'National Capital Region' ? 'Metro Manila' : province;
        const municipalitiesResponse = await fetch(
            `${postalApi}/municipalities?${new URLSearchParams({ province: provinceName })}`,
        );
        if (!municipalitiesResponse.ok) {
            throw new Error(`ZIP lookup failed with status ${municipalitiesResponse.status}`);
        }

        const municipalitiesResult: unknown = await municipalitiesResponse.json();
        if (
            typeof municipalitiesResult !== 'object' ||
            municipalitiesResult === null ||
            !('data' in municipalitiesResult) ||
            !Array.isArray(municipalitiesResult.data) ||
            !municipalitiesResult.data.every(isMunicipalityOption)
        ) {
            throw new Error('ZIP lookup returned an invalid municipality list.');
        }

        const municipality = municipalitiesResult.data.find(
            (option) => normalizeLocationName(option.name) === normalizeLocationName(city),
        );
        if (!municipality) return null;

        const barangaysResponse = await fetch(
            `${postalApi}/barangays?${new URLSearchParams({ municipality: municipality.code })}`,
        );
        if (!barangaysResponse.ok) {
            throw new Error(`ZIP lookup failed with status ${barangaysResponse.status}`);
        }

        const barangaysResult: unknown = await barangaysResponse.json();
        if (
            typeof barangaysResult !== 'object' ||
            barangaysResult === null ||
            !('data' in barangaysResult) ||
            !Array.isArray(barangaysResult.data) ||
            !barangaysResult.data.every(isPostalRecord)
        ) {
            throw new Error('ZIP lookup returned an invalid barangay list.');
        }

        const counts = new Map<string, number>();
        for (const barangay of barangaysResult.data) {
            for (const code of barangay.postal?.split('/').map((value) => value.trim()) ?? []) {
                if (/^\d{4}$/.test(code)) {
                    counts.set(code, (counts.get(code) ?? 0) + 1);
                }
            }
        }

        return [...counts.entries()].sort((first, second) => second[1] - first[1])[0]?.[0] ?? null;
    })().catch((error: unknown) => {
        postalCodeCache.delete(cacheKey);
        throw error;
    });

    postalCodeCache.set(cacheKey, request);

    return request;
}

function emptyOptionState(): OptionState {
    return { parentCode: '', options: [], loading: false, error: false };
}

export function PhilippineAddressFields({
    data,
    setData,
    errors,
    autoFillPostalCode = false,
}: {
    data: AddressData;
    setData: (field: keyof AddressData, value: string) => void;
    errors: Record<string, string>;
    autoFillPostalCode?: boolean;
}) {
    const [regions, setRegions] = useState<GeographicOption[]>([]);
    const [regionsLoading, setRegionsLoading] = useState(true);
    const [regionsError, setRegionsError] = useState(false);
    const [provinces, setProvinces] = useState<OptionState>(emptyOptionState);
    const [cities, setCities] = useState<OptionState>(emptyOptionState);
    const [barangays, setBarangays] = useState<OptionState>(emptyOptionState);
    const [retry, setRetry] = useState(0);
    const [postalCodeStatus, setPostalCodeStatus] = useState<'idle' | 'loading' | 'filled' | 'unavailable' | 'error'>('idle');
    const postalCodeLookupId = useRef(0);
    const postalCodeEdited = useRef(false);

    useEffect(() => {
        let active = true;
        setRegionsLoading(true);
        setRegionsError(false);

        getOptions('regions/').then(
            (options) => {
                if (active) setRegions(options);
            },
            () => {
                if (active) setRegionsError(true);
            },
        ).finally(() => {
            if (active) setRegionsLoading(false);
        });

        return () => {
            active = false;
        };
    }, [retry]);

    const selectedRegion = regions.find((region) => region.name === data.student_region);
    const selectedRegionCode = selectedRegion?.code;

    useEffect(() => {
        if (!selectedRegionCode) {
            setProvinces(emptyOptionState());
            return;
        }

        let active = true;
        setProvinces({ parentCode: selectedRegionCode, options: [], loading: true, error: false });

        getOptions(`regions/${selectedRegionCode}/provinces/`).then(
            (options) => {
                if (active) setProvinces({ parentCode: selectedRegionCode, options, loading: false, error: false });
            },
            () => {
                if (active) setProvinces({ parentCode: selectedRegionCode, options: [], loading: false, error: true });
            },
        );

        return () => {
            active = false;
        };
    }, [selectedRegionCode, retry]);

    const provinceOptions = provinces.parentCode === selectedRegionCode ? provinces.options : [];
    const selectedProvince = provinceOptions.find((province) => province.name === data.student_province);
    const cityParentCode =
        selectedProvince?.code ??
        (selectedRegionCode && provinces.parentCode === selectedRegionCode && !provinces.loading && provinceOptions.length === 0
            ? selectedRegionCode
            : undefined);
    const cityEndpoint = selectedProvince
        ? `provinces/${selectedProvince.code}/cities-municipalities/`
        : cityParentCode
          ? `regions/${cityParentCode}/cities-municipalities/`
          : undefined;

    useEffect(() => {
        if (!cityEndpoint || !cityParentCode) {
            setCities(emptyOptionState());
            return;
        }

        let active = true;
        setCities({ parentCode: cityParentCode, options: [], loading: true, error: false });

        getOptions(cityEndpoint).then(
            (options) => {
                if (active) setCities({ parentCode: cityParentCode, options, loading: false, error: false });
            },
            () => {
                if (active) setCities({ parentCode: cityParentCode, options: [], loading: false, error: true });
            },
        );

        return () => {
            active = false;
        };
    }, [cityEndpoint, cityParentCode, retry]);

    const cityOptions = cities.parentCode === cityParentCode ? cities.options : [];
    const selectedCity = cityOptions.find((city) => city.name === data.student_city);
    const selectedCityCode = selectedCity?.code;

    useEffect(() => {
        if (!selectedCityCode) {
            setBarangays(emptyOptionState());
            return;
        }

        let active = true;
        setBarangays({ parentCode: selectedCityCode, options: [], loading: true, error: false });

        getOptions(`cities-municipalities/${selectedCityCode}/barangays/`).then(
            (options) => {
                if (active) setBarangays({ parentCode: selectedCityCode, options, loading: false, error: false });
            },
            () => {
                if (active) setBarangays({ parentCode: selectedCityCode, options: [], loading: false, error: true });
            },
        );

        return () => {
            active = false;
        };
    }, [selectedCityCode, retry]);

    const barangayOptions = barangays.parentCode === selectedCityCode ? barangays.options : [];
    const hasLoadError = regionsError || provinces.error || cities.error || barangays.error;

    function selectRegion(code: string) {
        postalCodeLookupId.current += 1;
        setPostalCodeStatus('idle');
        setData('student_region', regions.find((region) => region.code === code)?.name ?? '');
        setData('student_province', '');
        setData('student_city', '');
        setData('student_barangay', '');
        setData('student_postal_code', '');
    }

    function selectProvince(code: string) {
        postalCodeLookupId.current += 1;
        setPostalCodeStatus('idle');
        setData('student_province', provinceOptions.find((province) => province.code === code)?.name ?? '');
        setData('student_city', '');
        setData('student_barangay', '');
        setData('student_postal_code', '');
    }

    function selectCity(code: string) {
        const cityName = cityOptions.find((city) => city.code === code)?.name ?? '';
        setData('student_city', cityName);
        setData('student_barangay', '');

        if (!autoFillPostalCode) return;

        const lookupId = ++postalCodeLookupId.current;
        postalCodeEdited.current = false;
        setData('student_postal_code', '');

        if (!cityName) {
            setPostalCodeStatus('idle');
            return;
        }

        setPostalCodeStatus('loading');
        getDefaultPostalCode(data.student_region, data.student_province, cityName).then(
            (postalCode) => {
                if (lookupId !== postalCodeLookupId.current) return;
                if (postalCode && !postalCodeEdited.current) {
                    setData('student_postal_code', postalCode);
                    setPostalCodeStatus('filled');
                } else {
                    setPostalCodeStatus(postalCode ? 'idle' : 'unavailable');
                }
            },
            () => {
                if (lookupId === postalCodeLookupId.current) {
                    setPostalCodeStatus(postalCodeEdited.current ? 'idle' : 'error');
                }
            },
        );
    }

    return (
        <div className="grid gap-5 sm:col-span-2 sm:grid-cols-2">
            <div className="space-y-2 sm:col-span-2">
                <Label htmlFor="student_address">House/Unit/Street address</Label>
                <Input
                    id="student_address"
                    value={data.student_address}
                    onChange={(event) => setData('student_address', event.target.value)}
                    maxLength={255}
                    required
                />
                {errors.student_address && <p className="text-destructive text-sm">{errors.student_address}</p>}
            </div>
            <div className="space-y-2">
                <Label htmlFor="student_region">Region</Label>
                <select
                    id="student_region"
                    value={selectedRegion?.code ?? ''}
                    onChange={(event) => selectRegion(event.target.value)}
                    disabled={regionsLoading}
                    required
                    className="border-input bg-background h-10 w-full rounded-md border px-3 text-sm disabled:opacity-50"
                >
                    <option value="">{regionsLoading ? 'Loading regions...' : 'Select a region'}</option>
                    {regions.map((region) => (
                        <option key={region.code} value={region.code}>
                            {region.name}
                        </option>
                    ))}
                </select>
                {errors.student_region && <p className="text-destructive text-sm">{errors.student_region}</p>}
            </div>
            <div className="space-y-2">
                <Label htmlFor="student_province">Province</Label>
                <select
                    id="student_province"
                    value={selectedProvince?.code ?? ''}
                    onChange={(event) => selectProvince(event.target.value)}
                    disabled={!selectedRegion || provinces.loading || provinceOptions.length === 0}
                    required={provinceOptions.length > 0}
                    className="border-input bg-background h-10 w-full rounded-md border px-3 text-sm disabled:opacity-50"
                >
                    <option value="">
                        {!selectedRegion
                            ? 'Select a region first'
                            : provinces.loading
                              ? 'Loading provinces...'
                              : provinceOptions.length
                                ? 'Select a province'
                                : 'Not applicable'}
                    </option>
                    {provinceOptions.map((province) => (
                        <option key={province.code} value={province.code}>
                            {province.name}
                        </option>
                    ))}
                </select>
                {errors.student_province && <p className="text-destructive text-sm">{errors.student_province}</p>}
            </div>
            <div className="space-y-2">
                <Label htmlFor="student_city">City/Municipality</Label>
                <select
                    id="student_city"
                    value={selectedCity?.code ?? ''}
                    onChange={(event) => selectCity(event.target.value)}
                    disabled={!cityEndpoint || cities.loading}
                    required
                    className="border-input bg-background h-10 w-full rounded-md border px-3 text-sm disabled:opacity-50"
                >
                    <option value="">{cities.loading ? 'Loading cities/municipalities...' : 'Select a city/municipality'}</option>
                    {cityOptions.map((city) => (
                        <option key={city.code} value={city.code}>
                            {city.name}
                        </option>
                    ))}
                </select>
                {errors.student_city && <p className="text-destructive text-sm">{errors.student_city}</p>}
            </div>
            <div className="space-y-2">
                <Label htmlFor="student_barangay">Barangay</Label>
                <select
                    id="student_barangay"
                    value={barangayOptions.find((barangay) => barangay.name === data.student_barangay)?.code ?? ''}
                    onChange={(event) =>
                        setData('student_barangay', barangayOptions.find((barangay) => barangay.code === event.target.value)?.name ?? '')
                    }
                    disabled={!selectedCity || barangays.loading}
                    required
                    className="border-input bg-background h-10 w-full rounded-md border px-3 text-sm disabled:opacity-50"
                >
                    <option value="">{barangays.loading ? 'Loading barangays...' : 'Select a barangay'}</option>
                    {barangayOptions.map((barangay) => (
                        <option key={barangay.code} value={barangay.code}>
                            {barangay.name}
                        </option>
                    ))}
                </select>
                {errors.student_barangay && <p className="text-destructive text-sm">{errors.student_barangay}</p>}
            </div>
            <div className="space-y-2">
                <Label htmlFor="student_postal_code">Postal code</Label>
                <Input
                    id="student_postal_code"
                    inputMode="numeric"
                    pattern="[0-9]{4}"
                    maxLength={4}
                    value={data.student_postal_code}
                    onChange={(event) => {
                        if (autoFillPostalCode) {
                            postalCodeEdited.current = true;
                            setPostalCodeStatus('idle');
                        }
                        setData('student_postal_code', event.target.value.replace(/\D/g, '').slice(0, 4));
                    }}
                    required
                />
                {errors.student_postal_code && <p className="text-destructive text-sm">{errors.student_postal_code}</p>}
                {autoFillPostalCode && ['loading', 'unavailable', 'error'].includes(postalCodeStatus) && (
                    <p className="text-muted-foreground text-sm" role="status" aria-live="polite">
                        {postalCodeStatus === 'loading'
                            ? 'Looking up the city ZIP code...'
                            : postalCodeStatus === 'unavailable'
                              ? 'No default ZIP code was found for this city. Enter it manually.'
                              : 'Unable to look up this city ZIP code. Enter it manually.'}
                    </p>
                )}
                {autoFillPostalCode && postalCodeStatus === 'filled' && (
                    <p className="text-muted-foreground text-sm">Auto-filled city ZIP code; check and edit it if your area uses another code.</p>
                )}
            </div>
            {hasLoadError && (
                <div className="text-destructive space-y-2 text-sm sm:col-span-2" role="alert">
                    <p>Unable to load Philippine address options. Please check your connection and try again.</p>
                    <button type="button" className="underline" onClick={() => setRetry((count) => count + 1)}>
                        Retry loading address options
                    </button>
                </div>
            )}
        </div>
    );
}
