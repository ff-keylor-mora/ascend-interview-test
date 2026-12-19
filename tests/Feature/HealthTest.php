<?php

declare(strict_types=1);

it('reports healthy', function (): void {
    $this->get('/up')->assertOk();
});
