<?php

namespace Tests\Unit;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tests\TestCase;

class InventarioLogicaTest extends TestCase
{
    use RefreshDatabase;

    private function crearCategoria(string $nombre = 'Maderas'): Categoria
    {
        return Categoria::create(['nombre' => $nombre]);
    }

    private function crearMarca(string $nombre = 'Anchico'): Marca
    {
        return Marca::create(['nombre' => $nombre]);
    }

    /** Prueba 1 */
    public function test_crear_producto_madera_valido(): void
    {
        $categoria = $this->crearCategoria('Maderas');
        $marca = $this->crearMarca();

        $producto = Producto::create([
            'nombre'       => 'Tablas 3/4"',
            'codigo'       => 'ANC-001',
            'precio'       => 18000,
            'stock'        => 50,
            'categoria_id' => $categoria->id,
            'marca_id'     => $marca->id,
            'descripcion'  => 'Tabla de madera para obra',
        ]);

        $this->assertDatabaseHas('producto', [
            'nombre' => 'Tablas 3/4"',
            'codigo' => 'ANC-001',
            'stock'  => 50,
        ]);
        $this->assertEquals(18000, $producto->precio);
    }

    /** Prueba 2 */
    public function test_rechazar_precio_negativo_en_producto(): void
    {
        $validator = Validator::make(
            ['precio' => -5000],
            ['precio' => ['required', 'numeric', 'min:0']]
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('precio', $validator->errors()->toArray());
    }

    /** Prueba 3 */
    public function test_rechazar_stock_negativo_en_producto(): void
    {
        $validator = Validator::make(
            ['stock' => -10],
            ['stock' => ['required', 'integer', 'min:0']]
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('stock', $validator->errors()->toArray());
    }

    /** Prueba 4 */
    public function test_sumar_stock_a_producto_existente(): void
    {
        $categoria = $this->crearCategoria('Maderas');
        $marca = $this->crearMarca();

        $producto = Producto::create([
            'nombre'       => 'Tablones',
            'codigo'       => 'ANC-003',
            'precio'       => 38000,
            'stock'        => 50,
            'categoria_id' => $categoria->id,
            'marca_id'     => $marca->id,
        ]);

        $producto->stock += 20;
        $producto->save();

        $this->assertEquals(70, $producto->fresh()->stock);
    }

    /** Prueba 5 */
    public function test_registrar_movimiento_entrada_al_sumar_stock(): void
    {
        $user = User::factory()->create();
        $categoria = $this->crearCategoria('Maderas');
        $marca = $this->crearMarca();

        $producto = Producto::create([
            'nombre'       => 'Cuartones',
            'codigo'       => 'ANC-005',
            'precio'       => 32000,
            'stock'        => 40,
            'categoria_id' => $categoria->id,
            'marca_id'     => $marca->id,
        ]);

        Movimiento::create([
            'producto_id' => $producto->id_producto,
            'user_id'     => $user->id,
            'tipo'        => 'entrada',
            'cantidad'    => 15,
            'descripcion' => 'Ingreso de stock desde Añadir Producto',
        ]);

        $this->assertDatabaseHas('movimientos', [
            'producto_id' => $producto->id_producto,
            'tipo'        => 'entrada',
            'cantidad'    => 15,
        ]);
    }

    /** Prueba 6 */
 /** Prueba 6 */
    /** Prueba 6 */
    public function test_registrar_movimiento_al_eliminar_producto(): void
    {
        $user = User::factory()->create();
        $categoria = $this->crearCategoria('Maderas');
        $marca = $this->crearMarca();

        $producto = Producto::create([
            'nombre'       => 'Esterilla',
            'codigo'       => 'ANC-013',
            'precio'       => 16000,
            'stock'        => 45,
            'categoria_id' => $categoria->id,
            'marca_id'     => $marca->id,
        ]);

        Movimiento::create([
            'producto_id' => $producto->id_producto,
            'user_id'     => $user->id,
            'tipo'        => 'salida',
            'cantidad'    => $producto->stock,
            'descripcion' => 'Producto eliminado del inventario: ' . $producto->nombre,
        ]);

        // Verificar que el movimiento de auditoría se registró antes de eliminar el producto
        $this->assertDatabaseHas('movimientos', [
            'producto_id' => $producto->id_producto,
            'tipo'        => 'salida',
            'cantidad'    => 45,
        ]);

        $id = $producto->id_producto;
        $producto->delete();

        $this->assertDatabaseMissing('producto', ['id_producto' => $id]);
    }

    /** Prueba 7 */
    public function test_detectar_producto_tipo_cercha(): void
    {
        $esCercha = Str::contains(Str::lower('Cerchas cortas'), 'cercha');
        $noEsCercha = Str::contains(Str::lower('Tablas 1"'), 'cercha');

        $this->assertTrue($esCercha);
        $this->assertFalse($noEsCercha);
    }

    /** Prueba 8 */
    public function test_calcular_stock_total_cerchas_por_longitud(): void
    {
        $stockPorMedida = [
            100 => 10,
            150 => 25,
            200 => 15,
            300 => 50,
        ];

        $this->assertEquals(100, array_sum($stockPorMedida));
    }

    /** Prueba 9 */
    public function test_limite_maximo_stock_cerchas_cortas(): void
    {
        $validator = Validator::make(
            ['stock_medida' => 120],
            ['stock_medida' => ['required', 'integer', 'min:0', 'max:100']]
        );

        $this->assertTrue($validator->fails());
    }

    /** Prueba 10 */
    public function test_relacion_categoria_filtra_maderas_y_encofrados(): void
    {
        $catMaderas = $this->crearCategoria('Maderas');
        $catEquipos = $this->crearCategoria('Equipos / Encofrados');
        $marca = $this->crearMarca();

        Producto::create([
            'nombre' => 'Guaduas', 'codigo' => 'ANC-009', 'precio' => 15000, 'stock' => 60, 'categoria_id' => $catMaderas->id, 'marca_id' => $marca->id,
        ]);
        Producto::create([
            'nombre' => 'Andamios', 'codigo' => 'ANC-014', 'precio' => 5500, 'stock' => 30, 'categoria_id' => $catEquipos->id, 'marca_id' => $marca->id,
        ]);

        $maderas = Producto::whereHas('categoria', fn ($q) => $q->where('nombre', 'Maderas'))->get();

        $this->assertCount(1, $maderas);
        $this->assertEquals('Guaduas', $maderas->first()->nombre);
    }
}