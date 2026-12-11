<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Carta real de El Gran Dragón (transcrita de la carta impresa, diciembre 2026).
 * Reemplaza todas las categorías y platos existentes.
 *
 * Formato de cada plato: [nombre, descripción, precio, icono, grupo, etiqueta, precio2, etiqueta2]
 */
class CartaSeeder extends Seeder
{
    public function run(): void
    {
        $incluyeBrasa = 'Incluye aguadito, papas fritas, ensalada y full cremas';
        $incluyeBroaster = 'Incluye papas fritas y ensalada';
        $conComboGD = 'Con arroz chaufa y lomo saltado';

        $carta = [
            'Pollo a la brasa' => [
                ['1 Pollo a la brasa', $incluyeBrasa, 65, 'flame', null, 'Sin chaufa', 70, 'Con chaufa'],
                ['1/2 Pollo a la brasa', $incluyeBrasa, 35, 'flame', null, 'Sin chaufa', 38, 'Con chaufa'],
                ['1/4 Pollo a la brasa', $incluyeBrasa, 18, 'flame', null, 'Sin chaufa', 21, 'Con chaufa'],
                ['1/8 Pollo a la brasa', $incluyeBrasa, 13, 'flame', null, 'Sin chaufa', 16, 'Con chaufa'],
            ],
            'Pollo broaster' => [
                ['1 Pollo broaster', $incluyeBroaster, 69, 'meat', null, 'Sin chaufa', 72, 'Con chaufa'],
                ['1/2 Pollo broaster', $incluyeBroaster, 40, 'meat', null, 'Sin chaufa', 43, 'Con chaufa'],
                ['1/4 Pollo broaster', $incluyeBroaster, 21, 'meat', null, 'Sin chaufa', 23, 'Con chaufa'],
                ['1/8 Pollo broaster', $incluyeBroaster, 15, 'meat', null, 'Sin chaufa', 16, 'Con chaufa'],
            ],
            'Mostritos' => [
                ['Mostrito Jr.', '1/8 de pollo, aguadito, papas fritas, ensalada, chaufa y full cremas', 16, 'meat'],
                ['Mostrito', '1/4 de pollo, aguadito, papas fritas, ensalada, chaufa y full cremas', 21, 'meat'],
            ],
            'Combinados Gran Dragón' => [
                ['1/4 Pollo a la brasa', $conComboGD, 25, 'flame', '1/4 Combinado Gran Dragón'],
                ['1/4 Pollo broaster', $conComboGD, 26, 'meat', '1/4 Combinado Gran Dragón'],
                ['1/8 Pollo a la brasa', $conComboGD, 21, 'flame', '1/8 Combinado Gran Dragón'],
                ['1/8 Pollo broaster', $conComboGD, 22, 'meat', '1/8 Combinado Gran Dragón'],
            ],
            'Chaufas y saltados' => [
                ['Arroz chaufa de pollo', null, 16, 'bowl'],
                ['Arroz chaufa de carne', null, 16, 'bowl'],
                ['Arroz chaufa de chancho', null, 16, 'bowl'],
                ['Arroz chaufa mixto', 'Incluye pollo y carne', 18, 'bowl'],
                ['Aeropuerto', null, 18, 'bowl'],
                ['Lomo saltado', null, 17, 'tools-kitchen-2'],
                ['Tallarín saltado de carne', null, 16, 'tools-kitchen-2'],
                ['Tallarín saltado de pollo', null, 16, 'tools-kitchen-2'],
            ],
            'Combinados' => [
                ['Arroz chaufa + lomo saltado', 'Lomo saltado de la casa con arroz chaufa', 16, 'bowl'],
                ['Arroz chaufa + tallarín saltado de carne', 'Tallarín saltado de la casa con arroz chaufa', 16, 'bowl'],
                ['Arroz chaufa + saltado de pollo', 'Arroz chaufa de la casa con saltado de pollo', 16, 'bowl'],
                ['Lomo saltado + tallarín saltado', 'Lomo saltado de la casa con tallarín saltado', 16, 'bowl'],
                ['Arroz chaufa + tallarín saltado de pollo', 'Lomo saltado de la casa con tallarín saltado', 17, 'bowl'],
                ['Combinado triple de carne', 'Lomo saltado, tallarín saltado de carne y arroz chaufa', 21, 'bowl'],
                ['Combinado triple de pollo', 'Pollo saltado, tallarín saltado de pollo y arroz chaufa', 22, 'bowl'],
            ],
            'Parrillas' => [
                ['Parrilla de pollo', 'Papa y ensalada', 22, 'grill'],
                ['Parrilla de res', 'Papa y ensalada', 24, 'grill'],
                ['Parrilla de chancho', 'Papa y ensalada', 22, 'grill'],
                ['Pollo a la plancha', 'Papa y ensalada', 22, 'grill'],
                ['Parrilla doble', 'Dos parrillas a su elección', 39, 'grill'],
                ['Parrilla triple', 'Tres parrillas a su elección', 57, 'grill'],
            ],
            'Salchipapas y porciones' => [
                ['Salchipapa', null, 12, 'tools-kitchen-2', 'Salchipapas'],
                ['Choripapa', null, 12, 'tools-kitchen-2', 'Salchipapas'],
                ['Salchipapa El Gran Dragón', 'Salchicha, papa y chorizo', 15, 'flame', 'Salchipapas'],
                ['Salchichaufa', null, 14, 'bowl', 'Salchipapas'],
                ['Arroz blanco', null, 6, 'bowl', 'Porciones'],
                ['Arroz chaufa', null, 9, 'bowl', 'Porciones'],
                ['Papas fritas', null, 12, 'tools-kitchen-2', 'Porciones'],
                ['Ensalada', null, 6, 'salad', 'Porciones'],
                ['Caldo de gallina', null, 15, 'soup', 'Caldo de gallina', 'Grande', 12, 'Pequeño'],
            ],
            'Bebidas' => [
                ['Chicha morada', null, 12, 'glass-full', 'Refrescos', '1 L', 6, '1/2 L'],
                ['Limonada', null, 15, 'glass-full', 'Refrescos', '1 L', 8, '1/2 L'],
                ['Maracuyá', null, 15, 'glass-full', 'Refrescos', '1 L', 8, '1/2 L'],
                ['Agua mineral', null, 3, 'bottle', 'Refrescos', '1/2 L'],
                ['Té', 'Manzanilla, anís o hierbabuena', 3, 'coffee', 'Bebidas calientes'],
                ['Café', null, 5, 'coffee', 'Bebidas calientes'],
                ['Gaseosa personal', null, 3, 'bottle', 'Gaseosas'],
                ['Gordita', null, 5, 'bottle', 'Gaseosas'],
                ['Gaseosa 1/2 L', 'Inca Kola o Coca-Cola', 5, 'bottle', 'Gaseosas'],
                ['Gaseosa 1 L', 'Inca Kola o Coca-Cola', 9, 'bottle', 'Gaseosas'],
                ['Gaseosa 2.5 L', 'Inca Kola o Coca-Cola', 12.50, 'bottle', 'Gaseosas'],
                ['Kola Escocesa', null, 9, 'bottle', 'Gaseosas', '1 L', 12, '1.5 L'],
            ],
        ];

        DB::transaction(function () use ($carta) {
            Categoria::query()->delete(); // los platos se borran en cascada

            $ordenCategoria = 0;
            foreach ($carta as $nombreCategoria => $platos) {
                $estilo = match ($nombreCategoria) {
                    'Mostritos' => 'cajas',
                    'Parrillas' => 'ancho',
                    default => 'lista',
                };
                $categoria = Categoria::create(['nombre' => $nombreCategoria, 'estilo' => $estilo, 'orden' => ++$ordenCategoria]);

                foreach ($platos as $i => $p) {
                    $categoria->platos()->create([
                        'nombre' => $p[0],
                        'descripcion' => $p[1],
                        'precio' => $p[2],
                        'icono' => $p[3],
                        'grupo' => $p[4] ?? null,
                        'precio_etiqueta' => $p[5] ?? null,
                        'precio_2' => $p[6] ?? null,
                        'precio_2_etiqueta' => $p[7] ?? null,
                        'visible' => true,
                        'orden' => $i + 1,
                    ]);
                }
            }
        });
    }
}
