<?php

namespace App\Models;

use App\Support\Ajustes;
use App\Support\Archivos;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $guarded = [];

    protected $casts = [
        'precio' => 'decimal:2',
        'precio_compra' => 'decimal:2',
        'activo' => 'boolean',
        'destacado' => 'boolean',
    ];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function marca()
    {
        return $this->belongsTo(Marca::class);
    }

    public function unidad()
    {
        return $this->belongsTo(Unidad::class);
    }

    public function variantes()
    {
        return $this->hasMany(ProductoVariante::class);
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoInventario::class)->latest();
    }

    /** Productos que se muestran en la tienda pública (activos, de categoría activa y, si así se configuró, con stock). */
    public function scopeVisiblesEnTienda($query)
    {
        return $query->where('activo', true)
            ->whereHas('categoria', fn ($c) => $c->where('activo', true))
            ->when(! Ajustes::bool('tienda-online.mostrar_agotados'), fn ($q) => $q->where('stock', '>', 0));
    }

    /** Lo que necesita la tarjeta de producto de la tienda (categoría y cantidad de variantes activas). */
    public function scopeParaTarjeta($query)
    {
        return $query->with('categoria')->withCount(['variantes as variantes_activas' => fn ($q) => $q->where('activo', true)]);
    }

    public function scopeStockBajo($query)
    {
        return $query->whereColumn('stock', '<=', 'stock_minimo');
    }

    public function getTieneVariantesAttribute(): bool
    {
        return $this->relationLoaded('variantes') ? $this->variantes->isNotEmpty() : $this->variantes()->exists();
    }

    public function getImagenUrlAttribute(): ?string
    {
        return Archivos::url($this->imagen);
    }

    /** Mejor descuento vigente (de producto, de su categoría o general). */
    public function descuentoVigente(): ?Descuento
    {
        return Descuento::vigentes()
            ->where(fn ($q) => $q->where('aplica_a', 'todos')
                ->orWhere(fn ($q) => $q->where('aplica_a', 'categoria')->where('categoria_id', $this->categoria_id))
                ->orWhere(fn ($q) => $q->where('aplica_a', 'producto')->where('producto_id', $this->id)))
            ->get()
            ->sortByDesc(fn (Descuento $d) => $d->ahorro((float) $this->precio))
            ->first();
    }

    /** Precio de venta con el descuento vigente aplicado. */
    public function precioFinal(?float $precioBase = null): float
    {
        $precio = $precioBase ?? (float) $this->precio;
        $descuento = $this->descuentoVigente();

        return $descuento ? round(max(0, $precio - $descuento->ahorro($precio)), 2) : $precio;
    }

    public function getMargenAttribute(): ?float
    {
        $precio = (float) $this->precio;

        return $precio > 0 ? round(($precio - (float) $this->precio_compra) * 100 / $precio, 1) : null;
    }
}
