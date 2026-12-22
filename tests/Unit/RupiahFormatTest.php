<?php

it('memformat rupiah sesuai AGENT.md §2.7, termasuk nilai negatif untuk baris koreksi', function () {
    expect(rupiah(1234567))->toBe('Rp1.234.567')
        ->and(rupiah('190000.00'))->toBe('Rp190.000')
        ->and(rupiah(0))->toBe('Rp0')
        ->and(rupiah(null))->toBe('Rp0')
        ->and(rupiah(-190000))->toBe('-Rp190.000')
        ->and(rupiah(-0.4))->toBe('Rp0');
});
