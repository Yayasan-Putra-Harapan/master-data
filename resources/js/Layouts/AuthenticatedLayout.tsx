import { PropsWithChildren, ReactNode, useEffect, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Toaster } from '@/Components/ui/sonner';
import { toast } from 'sonner';
import ThemeToggle from '@/Components/ThemeToggle';
import ApplicationLogo from '@/Components/ApplicationLogo';
import { Button } from '@/Components/ui/button';
import { Badge } from '@/Components/ui/badge';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
} from '@/Components/ui/sheet';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import {
    LayoutDashboard,
    School,
    GraduationCap,
    Award,
    Users,
    UserCheck,
    Building2,
    User as UserIcon,
    ChevronDown,
    LogOut,
    CalendarDays,
    Layers,
    Building,
    DoorOpen,
    BookOpen,
    BookOpenCheck,
    ClipboardList,
    Clock,
    Trophy,
    Truck,
    Code2,
    ExternalLink,
    KeyRound,
    UserCog,
    History,
    BarChart3,
    TrendingUp,
    ShieldCheck,
    Menu,
} from 'lucide-react';

let lastHandledSuccess: string | null = null;
let lastHandledError: string | null = null;

export default function AuthenticatedLayout({
    header,
    children,
}: PropsWithChildren<{ header?: ReactNode }>) {
    const { auth, flash } = usePage<PageProps>().props;
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

    useEffect(() => {
        if (flash?.success && flash.success !== lastHandledSuccess) {
            toast.success(flash.success);
            lastHandledSuccess = flash.success;
        } else if (!flash?.success) {
            lastHandledSuccess = null;
        }

        if (flash?.error && flash.error !== lastHandledError) {
            toast.error(flash.error);
            lastHandledError = flash.error;
        } else if (!flash?.error) {
            lastHandledError = null;
        }
    }, [flash]);

    const coreNavigation = [
        {
            name: 'Dashboard',
            href: route('dashboard'),
            icon: LayoutDashboard,
            current: route().current('dashboard'),
        },
        {
            name: 'Unit Pendidikan',
            href: route('units.index'),
            icon: School,
            current: route().current('units.*'),
        },
        {
            name: 'Data Siswa',
            href: route('siswa.index'),
            icon: GraduationCap,
            current: route().current('siswa.*'),
        },
        {
            name: 'Data Alumni',
            href: route('alumni.index'),
            icon: Award,
            current: route().current('alumni.*'),
        },
        {
            name: 'Data Guru',
            href: route('guru.index'),
            icon: UserCheck,
            current: route().current('guru.*'),
        },
        {
            name: 'Data Karyawan',
            href: route('karyawan.index'),
            icon: Users,
            current: route().current('karyawan.*'),
        },
        {
            name: 'Orang Tua / Wali',
            href: route('orang-tua.index'),
            icon: UserIcon,
            current: route().current('orang-tua.*'),
        },
    ];

    const extensionNavigation = [
        {
            name: 'Tahun Ajaran',
            href: route('tahun-ajaran.index'),
            icon: CalendarDays,
            current: route().current('tahun-ajaran.*'),
        },
        {
            name: 'Rombel / Kelas',
            href: route('kelas.index'),
            icon: Layers,
            current: route().current('kelas.*'),
        },
        {
            name: 'Bangunan Gedung',
            href: route('bangunan.index'),
            icon: Building,
            current: route().current('bangunan.*'),
        },
        {
            name: 'Ruangan Fasilitas',
            href: route('ruang.index'),
            icon: DoorOpen,
            current: route().current('ruang.*'),
        },
        {
            name: 'Kurikulum',
            href: route('kurikulum.index'),
            icon: BookOpenCheck,
            current: route().current('kurikulum.*'),
        },
        {
            name: 'Mata Pelajaran',
            href: route('mata-pelajaran.index'),
            icon: BookOpen,
            current: route().current('mata-pelajaran.*'),
        },
        {
            name: 'Plotting Guru Mapel',
            href: route('guru-mapel.index'),
            icon: ClipboardList,
            current: route().current('guru-mapel.*'),
        },
        {
            name: 'Jadwal Pelajaran',
            href: route('jadwal-pelajaran.index'),
            icon: Clock,
            current: route().current('jadwal-pelajaran.*'),
        },
        {
            name: 'Ekstrakurikuler',
            href: route('ekstrakurikuler.index'),
            icon: Trophy,
            current: route().current('ekstrakurikuler.*'),
        },
        {
            name: 'Rekanan & Vendor',
            href: route('vendor.index'),
            icon: Truck,
            current: route().current('vendor.*'),
        },
    ];

    const isSuperadmin = auth.user.role === 'superadmin';
    const isBackoffice = auth.user.role === 'superadmin' || auth.user.role === 'operator';
    const canAccessBi = ['superadmin', 'ketua_yayasan', 'kepala_sekolah'].includes(auth.user.role);
    const isGlobalScope = ['superadmin', 'ketua_yayasan'].includes(auth.user.role);

    const biNavigation = [
        {
            name: 'Ringkasan Eksekutif',
            href: route('bi.overview'),
            icon: BarChart3,
            current: route().current('bi.overview'),
        },
        {
            name: 'Akademik & Rombel',
            href: route('bi.akademik'),
            icon: GraduationCap,
            current: route().current('bi.akademik'),
        },
        {
            name: 'SDM & Rasio Guru',
            href: route('bi.sdm'),
            icon: TrendingUp,
            current: route().current('bi.sdm'),
        },
        {
            name: 'Sarpras & Vendor',
            href: route('bi.sarpras'),
            icon: Building2,
            current: route().current('bi.sarpras'),
        },
        {
            name: 'Kualitas Data MDM',
            href: route('data-quality.index'),
            icon: ShieldCheck,
            current: route().current('data-quality.*'),
        },
    ];

    const getRoleLabel = (role: string, unitKode?: string) => {
        switch (role) {
            case 'superadmin':
                return 'Superadmin Yayasan';
            case 'operator':
                return unitKode ? `Operator ${unitKode}` : 'Operator Unit';
            case 'guru':
                return unitKode ? `Guru ${unitKode}` : 'Guru';
            case 'pustakawan':
                return unitKode ? `Pustakawan ${unitKode}` : 'Pustakawan';
            case 'musyrif':
                return unitKode ? `Musyrif ${unitKode}` : 'Musyrif';
            case 'staf':
                return unitKode ? `Staf ${unitKode}` : 'Staf Unit';
            case 'kepala_sekolah':
                return unitKode ? `Kepala Sekolah ${unitKode}` : 'Kepala Sekolah';
            case 'ketua_yayasan':
                return 'Ketua Yayasan';
            case 'siswa':
                return unitKode ? `Siswa ${unitKode}` : 'Siswa';
            case 'orang_tua':
                return 'Orang Tua / Wali';
            default:
                return unitKode ? `${role} ${unitKode}` : role;
        }
    };

    const getRoleShort = (role: string, unitKode?: string) => {
        if (role === 'superadmin') return 'Admin';
        if (role === 'ketua_yayasan') return 'Yayasan';
        if (unitKode) return unitKode;
        return role;
    };

    const apiNavigation = [
        {
            name: 'Akses API Token',
            href: route('api-tokens.index'),
            icon: KeyRound,
            current: route().current('api-tokens.*'),
        },
        ...(isSuperadmin
            ? [
                  {
                      name: 'Kelola Pengguna',
                      href: route('users.index'),
                      icon: UserCog,
                      current: route().current('users.*'),
                  },
              ]
            : []),
        {
            name: 'Log Aktivitas Data',
            href: route('activity-logs.index'),
            icon: History,
            current: route().current('activity-logs.*'),
        },
    ];

    const renderSidebarNav = (onNavigate?: () => void) => (
        <>
            <nav className="flex-1 space-y-4 overflow-y-auto p-4">
                {isBackoffice && (
                    <div className="space-y-1">
                        <div className="px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
                            Entitas Inti (Core)
                        </div>
                        {coreNavigation.map((item) => {
                            const Icon = item.icon;
                            return (
                                <Link
                                    key={item.name}
                                    href={item.href}
                                    onClick={onNavigate}
                                    className={`flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors ${
                                        item.current
                                            ? 'bg-primary text-primary-foreground shadow-xs'
                                            : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground'
                                    }`}
                                >
                                    <Icon className="h-4 w-4 shrink-0" />
                                    <span>{item.name}</span>
                                </Link>
                            );
                        })}
                    </div>
                )}

                {isBackoffice && (
                    <div className="space-y-1 pt-1">
                        <div className="px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
                            Akademik & Logistik
                        </div>
                        {extensionNavigation.map((item) => {
                            const Icon = item.icon;
                            return (
                                <Link
                                    key={item.name}
                                    href={item.href}
                                    onClick={onNavigate}
                                    className={`flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors ${
                                        item.current
                                            ? 'bg-primary text-primary-foreground shadow-xs'
                                            : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground'
                                    }`}
                                >
                                    <Icon className="h-4 w-4 shrink-0" />
                                    <span>{item.name}</span>
                                </Link>
                            );
                        })}
                    </div>
                )}

                {canAccessBi && (
                    <div className="space-y-1 pt-1">
                        <div className="px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
                            Business Intelligence
                        </div>
                        {biNavigation.map((item) => {
                            const Icon = item.icon;
                            return (
                                <Link
                                    key={item.name}
                                    href={item.href}
                                    onClick={onNavigate}
                                    className={`flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors ${
                                        item.current
                                            ? 'bg-primary text-primary-foreground shadow-xs'
                                            : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground'
                                    }`}
                                >
                                    <Icon className="h-4 w-4 shrink-0" />
                                    <span>{item.name}</span>
                                </Link>
                            );
                        })}
                    </div>
                )}

                {isBackoffice && (
                    <div className="space-y-1 pt-1">
                        <div className="px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
                            Pengembang & API
                        </div>
                        {apiNavigation.map((item) => {
                            const Icon = item.icon;
                            return (
                                <Link
                                    key={item.name}
                                    href={item.href}
                                    onClick={onNavigate}
                                    className={`flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors ${
                                        item.current
                                            ? 'bg-primary text-primary-foreground shadow-xs'
                                            : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground'
                                    }`}
                                >
                                    <Icon className="h-4 w-4 shrink-0" />
                                    <span>{item.name}</span>
                                </Link>
                            );
                        })}
                    </div>
                )}
            </nav>

            <div className="border-t border-neutral-200 p-4 dark:border-neutral-800 space-y-2">
                {isBackoffice && (
                    <a
                        href="/docs/api"
                        target="_blank"
                        rel="noreferrer"
                        className="flex items-center justify-between rounded-md border border-neutral-200 bg-background px-3 py-2 text-xs font-medium text-foreground hover:bg-accent hover:text-accent-foreground transition-colors dark:border-neutral-800"
                    >
                        <div className="flex items-center gap-2">
                            <Code2 className="h-3.5 w-3.5 text-primary" />
                            <span>REST API Docs</span>
                        </div>
                        <ExternalLink className="h-3 w-3 text-muted-foreground" />
                    </a>
                )}

                <div className="rounded-lg bg-muted/50 p-3 text-xs text-muted-foreground">
                    <div className="flex items-center justify-between mb-1">
                        <span className="font-semibold text-foreground">
                            {getRoleLabel(auth.user.role, auth.user.unit?.kode_unit)}
                        </span>
                        <Badge variant={isGlobalScope ? 'default' : 'secondary'} className="text-[9px] h-4 py-0">
                            {isGlobalScope ? 'Global' : auth.user.unit?.kode_unit || 'Unit'}
                        </Badge>
                    </div>
                    <p>{isGlobalScope ? 'Otoritas Seluruh Unit' : auth.user.unit?.nama_unit || 'Lingkup Satuan Pendidikan'}</p>
                </div>
            </div>
        </>
    );

    return (
        <div className="flex min-h-screen bg-neutral-50/50 dark:bg-neutral-950">
            {/* Desktop Sidebar */}
            <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-neutral-200 bg-white shadow-sm dark:border-neutral-800 dark:bg-neutral-900 md:flex">
                <div className="flex h-16 shrink-0 items-center gap-3 border-b border-neutral-200 px-6 dark:border-neutral-800">
                    <div className="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-white p-1 shadow-xs">
                        <ApplicationLogo className="h-full w-full" />
                    </div>
                    <div>
                        <h1 className="text-sm font-semibold tracking-tight text-foreground">
                            {isBackoffice ? 'Yayasan MDM' : 'Yayasan BI'}
                        </h1>
                        <p className="text-xs text-muted-foreground">
                            {isBackoffice ? 'Putra Harapan' : 'Executive Analytics'}
                        </p>
                    </div>
                </div>
                {renderSidebarNav()}
            </aside>

            {/* Mobile Sidebar Drawer */}
            <Sheet open={mobileMenuOpen} onOpenChange={setMobileMenuOpen}>
                <SheetContent side="left" className="flex w-72 flex-col p-0 sm:max-w-xs">
                    <SheetHeader className="flex h-16 shrink-0 flex-row items-center gap-3 border-b border-border px-5 py-0 text-left">
                        <div className="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-white p-1 shadow-xs">
                            <ApplicationLogo className="h-full w-full" />
                        </div>
                        <div className="min-w-0">
                            <SheetTitle className="text-sm font-semibold tracking-tight text-foreground">
                                {isBackoffice ? 'Yayasan MDM' : 'Yayasan BI'}
                            </SheetTitle>
                            <p className="text-xs text-muted-foreground">
                                {isBackoffice ? 'Putra Harapan' : 'Executive Analytics'}
                            </p>
                        </div>
                    </SheetHeader>
                    {renderSidebarNav(() => setMobileMenuOpen(false))}
                </SheetContent>
            </Sheet>

            {/* Main Area */}
            <div className="flex min-w-0 flex-1 flex-col md:pl-64">
                {/* Header */}
                <header className="sticky top-0 z-20 flex h-16 items-center justify-between gap-2 border-b border-neutral-200 bg-white/80 px-4 backdrop-blur-md sm:px-6 dark:border-neutral-800 dark:bg-neutral-900/80">
                    <div className="flex min-w-0 items-center gap-2">
                        <Button
                            variant="ghost"
                            size="icon"
                            className="md:hidden shrink-0"
                            onClick={() => setMobileMenuOpen(true)}
                            aria-label="Buka menu navigasi"
                        >
                            <Menu className="h-5 w-5" />
                        </Button>
                        <div className="min-w-0 truncate">
                            {header ? (
                                header
                            ) : (
                                <h2 className="truncate text-base font-semibold text-neutral-900 dark:text-neutral-100">
                                    Sistem Informasi Master Data Yayasan
                                </h2>
                            )}
                        </div>
                    </div>

                    <div className="flex shrink-0 items-center gap-2">
                        {/* Dark Mode Toggle */}
                        <ThemeToggle />

                        {/* Official shadcn User Dropdown */}
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button variant="outline" size="sm" className="gap-2">
                                    <UserIcon className="h-4 w-4 shrink-0" />
                                    <span className="hidden max-w-[120px] truncate sm:inline">{auth.user.name}</span>
                                    <Badge variant={isGlobalScope ? 'default' : 'secondary'} className="text-[10px] h-4 py-0">
                                        {getRoleShort(auth.user.role, auth.user.unit?.kode_unit)}
                                    </Badge>
                                    <ChevronDown className="h-3 w-3 opacity-60" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-60">
                                <DropdownMenuLabel className="font-normal">
                                    <div className="flex flex-col space-y-1.5">
                                        <div className="flex items-center justify-between">
                                            <p className="text-xs text-muted-foreground">Signed in as</p>
                                            <Badge variant={isSuperadmin ? 'default' : 'secondary'} className="text-[10px] h-4 py-0">
                                                {getRoleLabel(auth.user.role, auth.user.unit?.kode_unit)}
                                            </Badge>
                                        </div>
                                        <p className="text-xs font-semibold leading-none truncate">{auth.user.email}</p>
                                    </div>
                                </DropdownMenuLabel>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem asChild>
                                    <Link href={route('profile.edit')} className="flex w-full items-center cursor-pointer">
                                        <UserIcon className="mr-2 h-4 w-4" />
                                        <span>Profile Akun</span>
                                    </Link>
                                </DropdownMenuItem>
                                {isSuperadmin && (
                                    <DropdownMenuItem asChild>
                                        <Link href={route('users.index')} className="flex w-full items-center cursor-pointer">
                                            <UserCog className="mr-2 h-4 w-4" />
                                            <span>Kelola Pengguna (RBAC)</span>
                                        </Link>
                                    </DropdownMenuItem>
                                )}
                                {isBackoffice && (
                                    <DropdownMenuItem asChild>
                                        <Link href={route('api-tokens.index')} className="flex w-full items-center cursor-pointer">
                                            <KeyRound className="mr-2 h-4 w-4" />
                                            <span>Akses API Token</span>
                                        </Link>
                                    </DropdownMenuItem>
                                )}
                                <DropdownMenuSeparator />
                                <DropdownMenuItem
                                    onClick={() => router.post(route('logout'))}
                                    className="text-destructive focus:text-destructive cursor-pointer"
                                >
                                    <LogOut className="mr-2 h-4 w-4" />
                                    <span>Log Out</span>
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </header>

                {/* Content */}
                <main className="min-w-0 flex-1 p-4 sm:p-6 lg:p-8">
                    {children}
                </main>
            </div>

            <Toaster position="top-right" richColors />
        </div>
    );
}
