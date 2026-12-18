<?php

declare(strict_types=1);

it('serves the public page', function (): void {
    $this->get('/')->assertOk();
});

it('reports healthy', function (): void {
    $this->get('/up')->assertOk();
});
