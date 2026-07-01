<?php

declare(strict_types=1);

namespace Support\Core\Bootstrappers;

use Stancl\Tenancy\Contracts\Tenant;

class FilesystemTenancyBootstrapper extends \Stancl\Tenancy\Bootstrappers\FilesystemTenancyBootstrapper
{
    public function bootstrap(Tenant $tenant)
    {
        parent::bootstrap($tenant);

        $originalRoot = $this->app['config']['filesystems.disks.public.url'];

        $this->app['config']['filesystems.disks.public.url'] =  $originalRoot . '/' . $tenant->getTenantKey();
    }
}
