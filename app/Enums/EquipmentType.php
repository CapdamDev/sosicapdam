<?php

namespace App\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum EquipmentType: string implements HasIcon, HasLabel
{
    case Desktop = 'desktop';
    case Laptop = 'laptop';
    case AllInOne = 'all_in_one';
    case Server = 'server';
    case Printer = 'printer';
    case Switch = 'switch';
    case Router = 'router';
    case AccessPoint = 'access_point';
    case IpPhone = 'ip_phone';
    case Camera = 'camera';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Desktop => 'PC de escritorio',
            self::Laptop => 'Laptop',
            self::AllInOne => 'Todo en uno',
            self::Server => 'Servidor',
            self::Printer => 'Impresora',
            self::Switch => 'Switch',
            self::Router => 'Router',
            self::AccessPoint => 'Access point',
            self::IpPhone => 'Teléfono IP',
            self::Camera => 'Cámara IP',
            self::Other => 'Otro',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Desktop, self::AllInOne => 'heroicon-o-computer-desktop',
            self::Laptop => 'heroicon-o-device-tablet',
            self::Server => 'heroicon-o-server-stack',
            self::Printer => 'heroicon-o-printer',
            self::Switch, self::Router => 'heroicon-o-arrows-right-left',
            self::AccessPoint => 'heroicon-o-wifi',
            self::IpPhone => 'heroicon-o-phone',
            self::Camera => 'heroicon-o-video-camera',
            self::Other => 'heroicon-o-cube',
        };
    }
}
