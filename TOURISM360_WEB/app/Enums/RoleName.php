<?php

namespace App\Enums;

enum RoleName: string
{
    case Tourist = 'tourist';
    case BusinessOwner = 'business_owner';
    case DestinationManager = 'destination_manager';
    case DataAnalyst = 'data_analyst';
    case Lecturer = 'lecturer';
    case Student = 'student';
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::Tourist => 'Wisatawan',
            self::BusinessOwner => 'Pelaku Usaha',
            self::DestinationManager => 'Pengelola Destinasi',
            self::DataAnalyst => 'Analis Data',
            self::Lecturer => 'Dosen',
            self::Student => 'Mahasiswa',
            self::SuperAdmin => 'Administrator',
        };
    }
}
