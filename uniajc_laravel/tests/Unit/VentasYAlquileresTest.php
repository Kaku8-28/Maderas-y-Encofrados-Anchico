<?php

namespace Tests\Unit;

use App\Models\Categoria;
use App\Models\DetalleVenta;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class VentasYAlquileresTest extends TestCase
{
    use RefreshDatabase;

    /** Prueba 11 */
    public function test_calcular_stock_total_plaquetas_por_medida(): void
    {
        $stockPlaquetas = [
            '30x60 cm'  => 24,
            '40x80 cm'  => 24,
            '50x100 cm' => 24,
            '60x120 cm' => 24,
            '50x140 cm' => 24,
        ];

        $this->assertEquals(120, array_sum($stockPlaquetas));
    }

    /** Prueba 12 */
    public function test_plaqueta_grande_tiene_medida_fija_70x140(): void
    {
        $medidasPlaquetaGrande = ['70x140 cm'];

        $this->assertCount(1, $medidasPlaquetaGrande);
        $this->assertEquals('70x140 cm', $medidasPlaquetaGrande[0]);
    }

    /** Prueba 13 */
    public function test_calcular_subtotal_detalle_venta(): void
    {
        $cantidad = 5;
        $precioUnitario = 18000;
        $subtotal = $cantidad * $precioUnitario;

        $this->assertEquals(90000, $subtotal);
    }

    /** Prueba 14 */
    public function test_calcular_total_venta_multiples_productos(): void
    {
        $detalles = [
            ['cantidad' => 2, 'precio' => 18000], // 36.000
            ['cantidad' => 3, 'precio' => 24000], // 72.000
            ['cantidad' => 1, 'precio' => 38000], // 38.000
        ];

        $total = collect($detalles)->sum(fn ($item) => $item['cantidad'] * $item['precio']);

        $this->assertEquals(146000, $total);
    }

    /** Prueba 15 */
    public function test_descontar_stock_al_registrar_venta(): void
    {
        $categoria = Categoria::create(['nombre' => 'Maderas']);
        $marca = Marca::create(['nombre' => 'Anchico']);

        $producto = Producto::create([
            'nombre'       => 'Tablas 1"',
            'codigo'       => 'ANC-002',
            'precio'       => 24000,
            'stock'        => 50,
            'categoria_id' => $categoria->id,
            'marca_id'     => $marca->id,
        ]);

        $cantidadVendida = 10;
        $producto->decrement('stock', $cantidadVendida);

        $this->assertEquals(40, $producto->fresh()->stock);
    }

    /** Prueba 16 */
    public function test_impedir_venta_con_stock_insuficiente(): void
    {
        $stockDisponible = 50;
        $cantidadSolicitada = 60;

        $puedeVender = $cantidadSolicitada <= $stockDisponible;

        $this->assertFalse($puedeVender);
    }

    /** Prueba 17 */
    public function test_registrar_venta_con_detalles_en_base_de_datos(): void
    {
        $user = User::factory()->create();
        $categoria = Categoria::create(['nombre' => 'Maderas']);
        $marca = Marca::create(['nombre' => 'Anchico']);

        $producto1 = Producto::create([
            'nombre' => 'Bastidores', 'codigo' => 'ANC-010', 'precio' => 9000, 'stock' => 45, 'categoria_id' => $categoria->id, 'marca_id' => $marca->id,
        ]);
        $producto2 = Producto::create([
            'nombre' => 'Caña menuda', 'codigo' => 'ANC-011', 'precio' => 3500, 'stock' => 150, 'categoria_id' => $categoria->id, 'marca_id' => $marca->id,
        ]);

        $venta = Venta::create([
            'nombre_cliente' => 'Carlos Pérez',
            'cedula_cliente' => '1144123456',
            'total'          => 53000,
            'user_id'        => $user->id,
        ]);

        DetalleVenta::create([
            'venta_id'        => $venta->id_venta,
            'producto_id'     => $producto1->id_producto,
            'cantidad'        => 2,
            'precio_unitario' => 9000,
            'subtotal'        => 18000,
        ]);

        DetalleVenta::create([
            'venta_id'        => $venta->id_venta,
            'producto_id'     => $producto2->id_producto,
            'cantidad'        => 10,
            'precio_unitario' => 3500,
            'subtotal'        => 35000,
        ]);

        $this->assertDatabaseHas('ventas', ['id_venta' => $venta->id_venta, 'total' => 53000]);
        $this->assertCount(2, $venta->detalles);
    }

    /** Prueba 18 */
    public function test_validar_datos_obligatorios_cliente_en_venta(): void
    {
        $validator = Validator::make(
            ['nombre_cliente' => '', 'cedula_cliente' => ''],
            [
                'nombre_cliente' => ['required', 'string', 'max:255'],
                'cedula_cliente' => ['required', 'string', 'max:30'],
            ]
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('nombre_cliente', $validator->errors()->toArray());
        $this->assertArrayHasKey('cedula_cliente', $validator->errors()->toArray());
    }

    /** Prueba 19 */
    public function test_calcular_tarifa_total_alquiler_por_dias(): void
    {
        $cantidadAndamios = 6;
        $tarifaDiaria = 5500;
        $diasAlquiler = 5;

        $totalAlquiler = $cantidadAndamios * $tarifaDiaria * $diasAlquiler;

        $this->assertEquals(165000, $totalAlquiler);
    }

    /** Prueba 20 */
    public function test_validar_fecha_devolucion_posterior_a_inicio(): void
    {
        $validator = Validator::make(
            [
                'fecha_inicio'     => '2026-12-10',
                'fecha_devolucion' => '2026-12-05',
            ],
            [
                'fecha_inicio'     => ['required', 'date'],
                'fecha_devolucion' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            ]
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('fecha_devolucion', $validator->errors()->toArray());
    }
}