<?php
namespace App\Services;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

class PcBuilder
{
    public function inspect(array $parts, bool $complete = false): array
    {
        $parts = array_filter($parts, fn ($id) => $id !== null && $id !== '');
        if (array_diff(array_keys($parts), array_keys(CATEGORIES))) {
            throw ValidationException::withMessages(['parts' => 'Компонент санаты дұрыс емес.']);
        }
        $products = Product::available()->whereIn('id', array_values($parts))->get()->keyBy('id');
        $selected = [];
        foreach ($parts as $category => $id) {
            $product = $products->get($id);
            if (!$product || $product->category !== $category || $product->stock < 1) {
                throw ValidationException::withMessages(['parts' => 'Таңдалған компонент қолжетімсіз. Қайта таңдаңыз.']);
            }
            $selected[$category] = $product;
        }
        $issues = [];
        $spec = fn ($type, $key) => $selected[$type]?->specs[$key] ?? null;
        // Check only components already selected; incomplete previews remain usable.
        if (isset($selected['cpu'], $selected['motherboard']) && $spec('cpu','socket') !== $spec('motherboard','socket')) {
            $issues[] = 'Процессор мен аналық тақшаның сокеттері сәйкес емес.';
        }
        if (isset($selected['ram'], $selected['motherboard']) && $spec('ram','memory') !== $spec('motherboard','memory')) {
            $issues[] = 'Жеделжад түрі аналық тақшаға сәйкес емес.';
        }
        if (isset($selected['cpu'], $selected['cooler']) && !in_array($spec('cpu','socket'), $spec('cooler','sockets'), true)) {
            $issues[] = 'Салқындатқыш бұл процессор сокетін қолдамайды.';
        }
        if (isset($selected['case'], $selected['motherboard']) && !in_array($spec('motherboard','format'), $spec('case','formats'), true)) {
            $issues[] = 'Аналық тақшаның форматы корпусқа сәйкес емес.';
        }
        if (isset($selected['case'], $selected['gpu']) && $spec('gpu','length') > $spec('case','gpu_max')) {
            $issues[] = 'Видеокарта ұзындығы корпус шегінен асады.';
        }
        if (isset($selected['case'], $selected['cooler']) && $spec('cooler','height') > $spec('case','cooler_max')) {
            $issues[] = 'Салқындатқыш биіктігі корпусқа сыймайды.';
        }
        if (isset($selected['psu'], $selected['gpu']) && $spec('psu','watts') < $spec('gpu','minimum_psu')) {
            $issues[] = 'Қуат блогы таңдалған видеокартаның ұсынылған қуатына жетпейді.';
        }
        if ($complete && count($selected) !== count(CATEGORIES)) {
            $issues[] = 'Жинақты аяқтау үшін барлық сегіз компонентті таңдаңыз.';
        }
        return ['selected' => $selected, 'issues' => $issues, 'total' => array_sum(array_map(fn ($p) => $p->price, $selected))];
    }

    public function requireComplete(array $parts): array
    {
        $result = $this->inspect($parts, true);
        if ($result['issues']) throw ValidationException::withMessages(['parts' => $result['issues']]);
        return $result;
    }
}
