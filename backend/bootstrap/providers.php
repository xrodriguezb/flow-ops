<?php

use App\Infrastructure\Providers\DomainServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;

return [
    DomainServiceProvider::class,
    AppServiceProvider::class,
    HorizonServiceProvider::class,
];
