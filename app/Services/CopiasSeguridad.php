<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Copias de seguridad de la base de datos en storage/app/copias.
 * - SQLite: copia exacta del archivo .sqlite
 * - MySQL/MariaDB/PostgreSQL: archivo .sql con los datos (INSERT) de cada tabla
 */
class CopiasSeguridad
{
    public function carpeta(): string
    {
        $ruta = storage_path('app/copias');
        File::ensureDirectoryExists($ruta);

        return $ruta;
    }

    public function listar(): array
    {
        return collect(File::files($this->carpeta()))
            ->filter(fn ($f) => in_array($f->getExtension(), ['sqlite', 'sql']))
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->map(fn ($f) => ['nombre' => $f->getFilename(), 'tamano' => $f->getSize(), 'fecha' => Carbon::createFromTimestamp($f->getMTime())])
            ->values()->all();
    }

    public function crear(): string
    {
        $conexion = DB::connection();
        $sello = now()->format('Y-m-d_His');

        if ($conexion->getDriverName() === 'sqlite' && $conexion->getDatabaseName() !== ':memory:') {
            $nombre = "copia_{$sello}.sqlite";
            DB::statement('VACUUM INTO ?', [$this->carpeta().'/'.$nombre]);

            return $nombre;
        }

        $nombre = "copia_{$sello}.sql";
        $f = fopen($this->carpeta().'/'.$nombre, 'w');
        fwrite($f, '-- Copia de datos de '.config('app.name').' ('.now()->toDateTimeString().")\n");
        foreach (Schema::getTableListing() as $tabla) {
            $tabla = str_contains($tabla, '.') ? substr($tabla, strrpos($tabla, '.') + 1) : $tabla;
            if (in_array($tabla, ['sessions', 'cache', 'cache_locks', 'jobs', 'failed_jobs', 'job_batches'])) {
                continue;
            }
            fwrite($f, "\n-- {$tabla}\nDELETE FROM {$tabla};\n");
            DB::table($tabla)->orderBy(DB::raw('1'))->lazy(500)->each(function ($fila) use ($f, $tabla) {
                $valores = array_map(fn ($v) => $v === null ? 'NULL' : DB::getPdo()->quote((string) $v), (array) $fila);
                fwrite($f, "INSERT INTO {$tabla} (".implode(', ', array_keys((array) $fila)).') VALUES ('.implode(', ', $valores).");\n");
            });
        }
        fclose($f);

        return $nombre;
    }

    public function ruta(string $nombre): string
    {
        abort_unless(preg_match('/^copia_[\d\-_]+\.(sqlite|sql)$/', $nombre), 404);
        $ruta = $this->carpeta().'/'.$nombre;
        abort_unless(File::exists($ruta), 404);

        return $ruta;
    }

    public function eliminar(string $nombre): void
    {
        File::delete($this->ruta($nombre));
    }

    public function conservarUltimas(int $cantidad): int
    {
        $sobran = array_slice($this->listar(), $cantidad);
        foreach ($sobran as $copia) {
            $this->eliminar($copia['nombre']);
        }

        return count($sobran);
    }
}
