<?php

namespace App\Providers;

use App\Models\BebanMengajar;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\Penggajian;
use App\Models\SlipGaji;
use App\Observers\PenggajianObserver;
use App\Observers\SlipGajiObserver;
use App\Policies\BebanMengajarPolicy;
use App\Policies\PegawaiPolicy;
use App\Policies\PengajuanCutiPolicy;
use App\Policies\SlipGajiPolicy;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        Penggajian::observe(PenggajianObserver::class);
        SlipGaji::observe(SlipGajiObserver::class);

        Gate::policy(Pegawai::class, PegawaiPolicy::class);
        Gate::policy(PengajuanCuti::class, PengajuanCutiPolicy::class);
        Gate::policy(BebanMengajar::class, BebanMengajarPolicy::class);
        Gate::policy(SlipGaji::class, SlipGajiPolicy::class);
    }
}
