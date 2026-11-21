<?php

namespace FlipPlay\Services;

class DisplayService
{
    private int $lineWidth;

    public function __construct(int $lineWidth = 70)
    {
        $this->lineWidth = $lineWidth;
    }

    private function line(string $char = '─'): string
    {
        return str_repeat($char, $this->lineWidth);
    }

    private function center(string $text): string
    {
        $pad = max(0, intval(($this->lineWidth - mb_strlen($text)) / 2));
        return str_repeat(' ', $pad) . $text;
    }

    public function header(string $title): void
    {
        echo "\n";
        echo $this->line('═') . "\n";
        echo $this->center($title) . "\n";
        echo $this->line('═') . "\n";
    }

    public function subHeader(string $title): void
    {
        echo "\n";
        echo "┌" . $this->line('─') . "┐\n";
        echo "│ " . str_pad($title, $this->lineWidth - 2) . "│\n";
        echo "└" . $this->line('─') . "┘\n";
    }

    public function divider(): void
    {
        echo $this->line() . "\n";
    }

    public function newLine(): void
    {
        echo "\n";
    }

    public function info(string $message): void
    {
        echo "  ℹ  $message\n";
    }

    public function success(string $message): void
    {
        echo "  $message\n";
    }

    public function warning(string $message): void
    {
        echo "  $message\n";
    }

    public function label(string $label, string $value = ''): void
    {
        if ($value !== '') {
            echo "  " . str_pad($label, 15) . ": $value\n";
        } else {
            echo "  $label\n";
        }
    }

    public function step(int $number, string $title): void
    {
        echo "\n";
        echo "  ◉ LANGKAH $number — $title\n";
        echo "  " . str_repeat('·', $this->lineWidth - 2) . "\n";
    }

    public function raw(string $text): void
    {
        echo $text . "\n";
    }
}
