<?php
const CATEGORIES = [
    'cpu' => 'Процессорлар', 'gpu' => 'Видеокарталар', 'motherboard' => 'Аналық тақшалар',
    'ram' => 'Жеделжад', 'ssd' => 'SSD дискілері', 'cooler' => 'Салқындату',
    'case' => 'Корпустар', 'psu' => 'Қуат блоктары',
];
const PART_NAMES = [
    'cpu' => 'Процессор', 'gpu' => 'Видеокарта', 'motherboard' => 'Аналық тақша', 'ram' => 'Жеделжад',
    'ssd' => 'SSD дискісі', 'cooler' => 'Салқындатқыш', 'case' => 'Корпус', 'psu' => 'Қуат блогы',
];
const SPEC_LABELS = ['socket'=>'Сокет','cores'=>'Ядро саны','threads'=>'Ағын саны','vram'=>'Видеожад','length'=>'Ұзындығы, мм','minimum_psu'=>'Ұсынылған PSU, W','memory'=>'Жад түрі','format'=>'Формат','capacity'=>'Сыйымдылық','interface'=>'Интерфейс','sockets'=>'Сокеттер','height'=>'Биіктігі, мм','formats'=>'Тақша форматтары','gpu_max'=>'GPU шегі, мм','cooler_max'=>'Кулер шегі, мм','watts'=>'Қуат, W'];
function money(int $value): string { return number_format($value, 0, '.', ' ').' ₸'; }
function symbol(string $name, int $size = 20): string
{
    $paths = [
        'cart' => '<path d="M3 3h2l2.5 12h11l2-8H6M9 20h.01M18 20h.01"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'cpu' => '<rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9 3v3m6-3v3M9 18v3m6-3v3M3 9h3m-3 6h3m12-6h3m-3 6h3"/><rect x="9" y="9" width="6" height="6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/>',
        'box' => '<path d="m3 7 9-4 9 4-9 4-9-4Zm0 0v10l9 4 9-4V7M12 11v10M7 5l10 4"/>',
        'remove' => '<path d="M5 7h14M9 7V4h6v3M7 7l1 13h8l1-13M10 11v5m4-5v5"/>',
        'shield' => '<path d="M12 3 4 6v6c0 5 8 9 8 9s8-4 8-9V6l-8-3Z"/><path d="m8 12 3 3 5-6"/>',
    ];
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths[$name].'</svg>';
}
