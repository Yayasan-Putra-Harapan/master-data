import { router } from '@inertiajs/react';
import { Filter, Lock, RotateCcw } from 'lucide-react';
import { Button } from '@/Components/ui/button';
import { Badge } from '@/Components/ui/badge';
import { formatJenjangLabel } from '@/lib/utils';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/Components/ui/select';
import type {
    BiFilterState,
    BiTahunAjaranOption,
    BiUnitOption,
} from '@/types/bi';

interface BiFilterBarProps {
    routeName: string;
    units: BiUnitOption[];
    tahunAjaran: BiTahunAjaranOption[];
    angkatanOptions: string[];
    filters: BiFilterState;
    showTahunAjaran?: boolean;
    showAngkatan?: boolean;
}

export default function BiFilterBar({
    routeName,
    units,
    tahunAjaran,
    angkatanOptions,
    filters,
    showTahunAjaran = true,
    showAngkatan = true,
}: BiFilterBarProps) {
    const applyFilter = (patch: Partial<Pick<BiFilterState, 'unit_id' | 'tahun_ajaran_id' | 'angkatan'>>) => {
        const next = {
            unit_id: patch.unit_id ?? filters.unit_id,
            tahun_ajaran_id: patch.tahun_ajaran_id ?? filters.tahun_ajaran_id,
            angkatan: patch.angkatan ?? filters.angkatan,
        };

        const query: Record<string, string> = {};
        if (!filters.is_unit_locked && next.unit_id !== 'all') {
            query.unit_id = next.unit_id;
        }
        if (showTahunAjaran && next.tahun_ajaran_id !== 'all') {
            query.tahun_ajaran_id = next.tahun_ajaran_id;
        }
        if (showAngkatan && next.angkatan !== 'all') {
            query.angkatan = next.angkatan;
        }

        router.get(route(routeName), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const hasActiveFilter =
        (!filters.is_unit_locked && filters.unit_id !== 'all') ||
        (showTahunAjaran && filters.tahun_ajaran_id !== 'all') ||
        (showAngkatan && filters.angkatan !== 'all');

    const resetAll = () => {
        router.get(route(routeName), {}, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-card p-3 shadow-xs">
            <div className="flex w-full flex-wrap items-center gap-2.5 sm:w-auto">
                <div className="flex items-center gap-1.5 px-1 text-xs font-medium text-muted-foreground">
                    <Filter className="h-3.5 w-3.5" />
                    <span>Filter Analitik:</span>
                </div>

                {filters.is_unit_locked ? (
                    <Badge variant="secondary" className="gap-1.5 py-1.5 px-3 text-xs">
                        <Lock className="h-3 w-3" />
                        {units[0] ? `${units[0].jenjang_label || formatJenjangLabel(units[0].jenjang)} — ${units[0].nama_unit}` : 'Unit Terkunci'}
                    </Badge>
                ) : (
                    <Select
                        value={filters.unit_id}
                        onValueChange={(val) => applyFilter({ unit_id: val })}
                    >
                        <SelectTrigger className="h-8 w-full sm:w-[220px] text-xs">
                            <SelectValue placeholder="Semua Unit Pendidikan" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Unit Pendidikan</SelectItem>
                            {units.map((u) => (
                                <SelectItem key={u.id} value={String(u.id)}>
                                    {u.jenjang_label || formatJenjangLabel(u.jenjang)} — {u.nama_unit}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                )}

                {showTahunAjaran && (
                    <Select
                        value={filters.tahun_ajaran_id}
                        onValueChange={(val) => applyFilter({ tahun_ajaran_id: val })}
                    >
                        <SelectTrigger className="h-8 w-full sm:w-[195px] text-xs">
                            <SelectValue placeholder="Semua Tahun Ajaran" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Tahun Ajaran</SelectItem>
                            {tahunAjaran.map((ta) => (
                                <SelectItem key={ta.id} value={String(ta.id)}>
                                    {ta.nama} ({ta.semester})
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                )}

                {showAngkatan && (
                    <Select
                        value={filters.angkatan}
                        onValueChange={(val) => applyFilter({ angkatan: val })}
                    >
                        <SelectTrigger className="h-8 w-full sm:w-[155px] text-xs">
                            <SelectValue placeholder="Semua Angkatan" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Angkatan</SelectItem>
                            {angkatanOptions.map((year) => (
                                <SelectItem key={year} value={year}>
                                    Angkatan {year}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                )}

                {hasActiveFilter && (
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={resetAll}
                        className="h-8 px-2 text-xs text-muted-foreground"
                    >
                        <RotateCcw className="mr-1 h-3.5 w-3.5" />
                        Reset
                    </Button>
                )}
            </div>

            <Badge variant="outline" className="text-[11px] font-normal text-muted-foreground">
                Single Source of Truth · Read-Only BI
            </Badge>
        </div>
    );
}
