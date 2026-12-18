<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ListItem;
use App\Models\Product;
use App\Support\PantryList;

final readonly class ListAddResult
{
    public function __construct(
        public ListItem $item,
        public Product $product,
        public ListAddOutcome $outcome,
    ) {}

    public function withOutcome(ListAddOutcome $outcome): self
    {
        return new self($this->item, $this->product, $outcome);
    }

    /** Message shown to the coordinator. */
    public function message(): string
    {
        $name = "“{$this->product->name}”";
        $list = $this->item->list;

        return match ($this->outcome) {
            ListAddOutcome::Added => "Added {$name} to {$list->label()}.",
            ListAddOutcome::CreatedAndAdded => "Created {$name} and added it to {$list->label()}.",
            ListAddOutcome::Moved => "Moved {$name} from {$list->other()->label()} to {$list->label()}.",
            ListAddOutcome::Reactivated => "{$name} is shown on the public page again.",
            ListAddOutcome::AlreadyOnList => "{$name} is already on this list.",
        };
    }

    public function listChanged(): bool
    {
        return $this->outcome !== ListAddOutcome::AlreadyOnList;
    }

    public function isFor(PantryList $list): bool
    {
        return $this->item->list === $list;
    }
}
