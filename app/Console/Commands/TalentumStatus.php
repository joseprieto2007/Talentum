<?php

namespace App\Console\Commands;

use App\Console\InstallationStatus;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('talentum:status')]
#[Description('Consulta el estado de la instalación de Talentum')]
class TalentumStatus extends Command
{
    public function handle(InstallationStatus $installation): int
    {
        $this->info('TALENTUM · Estado del sistema');

        $status = $installation->inspect();
        $rows = [];

        foreach ($status['details'] as $label => $value) {
            $rows[] = [$label, $value];
        }

        $this->table(['Comprobación', 'Resultado'], $rows);
        $this->line('Estado de instalación: '.$status['state']);
        $this->line($status['message']);

        return $status['state'] === InstallationStatus::COMPLETE ? self::SUCCESS : self::FAILURE;
    }
}
