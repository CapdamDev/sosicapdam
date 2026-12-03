<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** What the problem is about. Each topic belongs to one TicketCategory. */
enum TicketTopic: string implements HasLabel
{
    // Soporte general (hardware, red y sistemas de operación)
    case NoInternet = 'no_internet';
    case CorporateNetwork = 'corporate_network';
    case EmpressSystem = 'empress_system';
    case Aguacom = 'aguacom';
    case Hardware = 'hardware';
    case Printer = 'printer';
    case Phone = 'phone';
    case OtherGeneral = 'other_general';

    // Software
    case Programming = 'programming';
    case Access = 'access';
    case Credentials = 'credentials';
    case Password = 'password';
    case Email = 'email';
    case Installation = 'installation';
    case OtherSoftware = 'other_software';

    public function getLabel(): string
    {
        return match ($this) {
            self::NoInternet => 'Sin internet',
            self::CorporateNetwork => 'Red empresarial',
            self::EmpressSystem => 'Empress System',
            self::Aguacom => 'AGUACOM',
            self::Hardware => 'Equipo de cómputo (no enciende, lento, piezas)',
            self::Printer => 'Impresora o escáner',
            self::Phone => 'Teléfono',
            self::OtherGeneral => 'Otro',
            self::Programming => 'Programación / sistemas internos',
            self::Access => 'Accesos y permisos',
            self::Credentials => 'Credenciales / cuentas de usuario',
            self::Password => 'Contraseñas',
            self::Email => 'Correo electrónico',
            self::Installation => 'Instalación de programas',
            self::OtherSoftware => 'Otro',
        };
    }

    public function category(): TicketCategory
    {
        return match ($this) {
            self::NoInternet, self::CorporateNetwork, self::EmpressSystem, self::Aguacom,
            self::Hardware, self::Printer, self::Phone, self::OtherGeneral => TicketCategory::General,
            default => TicketCategory::Software,
        };
    }
}
