namespace App\Enums;

enum EstadoIngreso: string {
    case Pendiente = 'Pendiente';
    case Aprobado  = 'Aprobado';
    case Rechazado = 'Rechazado';

    public function label(): string {
        return match($this) {
            self::Pendiente => 'Pendiente de Aprobación',
            self::Aprobado  => 'Aprobado (En Inventario)',
            self::Rechazado => 'Rechazado',
        };
    }

    public function badgeClasses(): string {
        return match($this) {
            self::Pendiente => 'bg-amber-100 text-amber-700',
            self::Aprobado  => 'bg-lima/20 text-oscuro',
            self::Rechazado => 'bg-red-100 text-red-700',
        };
    }

    public function esFinal(): bool {
        return in_array($this, [self::Aprobado, self::Rechazado]);
    }
}