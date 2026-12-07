import { LocateFixed, MapPin, Minus, Plus } from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
import { toast } from 'sonner';

type LocationPinPickerProps = {
    latitude: string;
    longitude: string;
    onChange: (lat: string, lng: string) => void;
    label?: string;
    helperText?: string;
};

const DEFAULT_LAT = -6.2088;
const DEFAULT_LNG = 106.8456;

function latToTileY(lat: number, zoom: number): number {
    const rad = (lat * Math.PI) / 180;
    const n = 2 ** zoom;
    return (
        ((1 - Math.log(Math.tan(rad) + 1 / Math.cos(rad)) / Math.PI) / 2) * n
    );
}

function lngToTileX(lng: number, zoom: number): number {
    const n = 2 ** zoom;
    return ((lng + 180) / 360) * n;
}

function tileYToLat(y: number, zoom: number): number {
    const n = Math.PI - (2 * Math.PI * y) / 2 ** zoom;
    return (180 / Math.PI) * Math.atan(0.5 * (Math.exp(n) - Math.exp(-n)));
}

function tileXToLng(x: number, zoom: number): number {
    return (x / 2 ** zoom) * 360 - 180;
}

export default function LocationPinPicker({
    latitude,
    longitude,
    onChange,
    label = 'Titik Lokasi Tugas (Peta & GPS)',
    helperText = 'Klik "Gunakan Lokasi Saat Ini" atau klik pada peta untuk menentukan pin lokasi kerja.',
}: LocationPinPickerProps) {
    const parsedLat = Number.parseFloat(latitude);
    const parsedLng = Number.parseFloat(longitude);
    const currentLat = Number.isFinite(parsedLat) ? parsedLat : DEFAULT_LAT;
    const currentLng = Number.isFinite(parsedLng) ? parsedLng : DEFAULT_LNG;

    const [zoom, setZoom] = useState<number>(15);
    const [locating, setLocating] = useState<boolean>(false);
    const mapBoxRef = useRef<HTMLDivElement | null>(null);

    const tileGrid = useMemo(() => {
        const centerTileX = lngToTileX(currentLng, zoom);
        const centerTileY = latToTileY(currentLat, zoom);
        const baseX = Math.floor(centerTileX);
        const baseY = Math.floor(centerTileY);
        const fracX = centerTileX - baseX;
        const fracY = centerTileY - baseY;
        const maxTile = 2 ** zoom;

        const tiles: Array<{
            key: string;
            src: string;
            offsetX: number;
            offsetY: number;
        }> = [];

        for (let dy = -1; dy <= 1; dy++) {
            for (let dx = -1; dx <= 1; dx++) {
                const tx = (((baseX + dx) % maxTile) + maxTile) % maxTile;
                const ty = baseY + dy;
                if (ty < 0 || ty >= maxTile) continue;

                tiles.push({
                    key: `${zoom}-${tx}-${ty}`,
                    src: `https://tile.openstreetmap.org/${zoom}/${tx}/${ty}.png`,
                    offsetX: (dx - fracX) * 256,
                    offsetY: (dy - fracY) * 256,
                });
            }
        }

        return tiles;
    }, [currentLat, currentLng, zoom]);

    const handleUseCurrentLocation = () => {
        if (typeof navigator === 'undefined' || !navigator.geolocation) {
            toast.error('Browser Anda tidak mendukung fitur GPS.');
            return;
        }

        setLocating(true);
        navigator.geolocation.getCurrentPosition(
            (position) => {
                const latStr = position.coords.latitude.toFixed(6);
                const lngStr = position.coords.longitude.toFixed(6);
                onChange(latStr, lngStr);
                setZoom(16);
                setLocating(false);
                toast.success('Lokasi GPS perangkat berhasil ditangkap.');
            },
            (err) => {
                setLocating(false);
                if (err.code === err.PERMISSION_DENIED) {
                    toast.error(
                        'Izin lokasi ditolak. Aktifkan akses lokasi pada browser Anda.',
                    );
                } else {
                    toast.error('Gagal mengambil lokasi GPS saat ini.');
                }
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0,
            },
        );
    };

    const handleMapClick = (e: React.MouseEvent<HTMLDivElement>) => {
        const container = mapBoxRef.current;
        if (!container) return;

        const rect = container.getBoundingClientRect();
        const clickDx = e.clientX - (rect.left + rect.width / 2);
        const clickDy = e.clientY - (rect.top + rect.height / 2);

        const centerTileX = lngToTileX(currentLng, zoom);
        const centerTileY = latToTileY(currentLat, zoom);

        const nextTileX = centerTileX + clickDx / 256;
        const nextTileY = centerTileY + clickDy / 256;

        const nextLat = Math.max(
            -85,
            Math.min(85, tileYToLat(nextTileY, zoom)),
        );
        const nextLng = Math.max(
            -180,
            Math.min(180, tileXToLng(nextTileX, zoom)),
        );

        onChange(nextLat.toFixed(6), nextLng.toFixed(6));
    };

    return (
        <div className="space-y-2">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <label className="block text-xs font-semibold text-[#17233A]">
                    {label}
                </label>

                <button
                    type="button"
                    onClick={handleUseCurrentLocation}
                    disabled={locating}
                    className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-[#173765]/20 bg-[#F0F8FB] px-3 py-1.5 text-[11px] font-bold text-[#173765] transition hover:bg-[#D8F1F6] disabled:opacity-60"
                >
                    <LocateFixed
                        className={`size-3.5 ${locating ? 'animate-spin' : ''}`}
                    />
                    <span>
                        {locating
                            ? 'Mendeteksi GPS...'
                            : 'Gunakan Lokasi Saat Ini'}
                    </span>
                </button>
            </div>

            <div
                ref={mapBoxRef}
                onClick={handleMapClick}
                role="button"
                tabIndex={0}
                onKeyDown={(e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        handleUseCurrentLocation();
                    }
                }}
                aria-label="Peta interaktif pemilihan pin lokasi"
                className="relative h-52 w-full cursor-crosshair overflow-hidden rounded-xl border border-[#DFE6ED] bg-slate-100 select-none"
            >
                {/* OpenStreetMap Tile Layer */}
                <div className="pointer-events-none absolute top-1/2 left-1/2">
                    {tileGrid.map((tile) => (
                        <img
                            key={tile.key}
                            src={tile.src}
                            alt=""
                            draggable={false}
                            style={{
                                position: 'absolute',
                                width: '256px',
                                height: '256px',
                                maxWidth: 'none',
                                transform: `translate(${tile.offsetX}px, ${tile.offsetY}px)`,
                            }}
                        />
                    ))}
                </div>

                {/* Center Pin */}
                <div className="pointer-events-none absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-full">
                    <div className="flex flex-col items-center">
                        <div className="flex size-8 items-center justify-center rounded-full bg-[#173765] text-white shadow-lg ring-2 ring-white">
                            <MapPin className="size-4" />
                        </div>
                        <div className="h-2 w-0.5 bg-[#173765]" />
                    </div>
                </div>

                {/* Zoom Controls */}
                <div
                    className="absolute top-2.5 right-2.5 flex flex-col overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm"
                    onClick={(e) => e.stopPropagation()}
                >
                    <button
                        type="button"
                        onClick={() => setZoom((z) => Math.min(18, z + 1))}
                        className="flex size-7 items-center justify-center text-slate-700 hover:bg-slate-100"
                        aria-label="Perbesar peta"
                    >
                        <Plus className="size-3.5" />
                    </button>
                    <button
                        type="button"
                        onClick={() => setZoom((z) => Math.max(11, z - 1))}
                        className="flex size-7 items-center justify-center border-t border-slate-200 text-slate-700 hover:bg-slate-100"
                        aria-label="Perkecil peta"
                    >
                        <Minus className="size-3.5" />
                    </button>
                </div>

                {/* Coordinates Badge & OSM Attribution */}
                <div className="pointer-events-none absolute bottom-2 left-2 rounded-md bg-white/90 px-2 py-1 text-[10px] font-semibold text-[#17233A] shadow-xs backdrop-blur-xs">
                    Pin aktif: {currentLat.toFixed(5)}, {currentLng.toFixed(5)}
                </div>
                <div className="pointer-events-none absolute right-2 bottom-2 rounded bg-white/80 px-1.5 py-0.5 text-[9px] text-slate-500">
                    © OpenStreetMap
                </div>
            </div>

            <p className="text-[11px] text-[#607087]">{helperText}</p>
        </div>
    );
}
