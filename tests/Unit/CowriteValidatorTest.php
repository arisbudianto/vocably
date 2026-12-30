<?php

namespace Tests\Unit;

use App\Support\CowriteValidator as V;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CowriteValidatorTest extends TestCase
{
    #[DataProvider('forms')]
    public function test_bentuk_kata(string $text, string $target, bool $expected): void
    {
        $this->assertSame($expected, V::containsTarget($text, $target));
    }

    public static function forms(): array
    {
        return [
            ['They attacked it.', 'attack', true], ['An attacker came.', 'attack', false], ['He attackked me.', 'attack', false],
            ['The bus stopped.', 'stop', true], ['She said hello.', 'say', true], ['I sleep in a bed.', 'be', false],
            ['He lay down.', 'lie', false], ['He is taller than me.', 'tall', true], ['The taller tree fell.', 'tall', false],
            ['I woke up early.', 'wake up', true], ['It is two o\'clock.', 'o’clock', true], ['I saw an owl.', 'a, an', true],
        ];
    }

    public function test_kata_lepas_dan_bahasa_indonesia(): void
    {
        foreach (['attack', 'attack, button', 'the button', 'button button'] as $text) {
            $this->assertTrue(V::shouldReject($text, ['attack', 'button']), $text);
        }
        foreach (['Birds fly.', 'This works.'] as $text) {
            $this->assertFalse(V::shouldReject($text, ['bird', 'fly', 'work']), $text);
        }
        $this->assertFalse(V::shouldReject('Okay.', ['attack']));
        $this->assertTrue(V::containsIndonesian('aku attack temanku', ['attack']));
        $this->assertFalse(V::containsIndonesian('Then Dan met Ada at the bank.', []));
    }
}
