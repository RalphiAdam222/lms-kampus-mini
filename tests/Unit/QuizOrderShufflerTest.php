<?php

namespace Tests\Unit;

use App\Services\QuizOrderShuffler;
use PHPUnit\Framework\TestCase;

class QuizOrderShufflerTest extends TestCase
{
    public function test_question_order_is_permutation_never_master_and_varies(): void
    {
        $master = range(1, 10);
        $orders = [];
        for ($i = 0; $i < 50; $i++) {
            $order = QuizOrderShuffler::questionOrder($master, true);
            $sorted = $order;
            sort($sorted);
            $this->assertSame($master, $sorted, 'Urutan harus permutasi semua soal');
            $this->assertNotSame($master, $order, 'Nomor soal tidak boleh sama persis dengan urutan master dosen');
            $orders[] = implode(',', $order);
        }
        $this->assertGreaterThan(1, count(array_unique($orders)), 'Urutan harus berbeda-beda antar-percobaan');
    }

    public function test_question_order_unchanged_when_shuffle_off_or_single_question(): void
    {
        $this->assertSame([3, 1, 2], QuizOrderShuffler::questionOrder([3, 1, 2], false));
        $this->assertSame([7], QuizOrderShuffler::questionOrder([7], true));
        $this->assertSame([], QuizOrderShuffler::questionOrder([], true));
        // Dua soal: satu-satunya permutasi selain master adalah tertukar.
        $this->assertSame([2, 1], QuizOrderShuffler::questionOrder([1, 2], true));
    }

    public function test_seeded_shuffle_stable_within_attempt_and_varies_across_attempt_question_context(): void
    {
        $options = ['A', 'B', 'C', 'D', 'E', 'F'];

        $first = QuizOrderShuffler::seededShuffle($options, 11, 101, 'options');
        $again = QuizOrderShuffler::seededShuffle($options, 11, 101, 'options');
        $this->assertSame($first, $again, 'Stabil untuk percobaan+soal yang sama (refresh/autosave)');
        $sorted = $first;
        sort($sorted);
        $this->assertSame($options, $sorted);
        $this->assertNotSame($options, $first);

        $byAttempt = [];
        $byQuestion = [];
        $byContext = [];
        for ($i = 1; $i <= 12; $i++) {
            $byAttempt[] = implode(',', QuizOrderShuffler::seededShuffle($options, $i, 101, 'options'));
            $byQuestion[] = implode(',', QuizOrderShuffler::seededShuffle($options, 11, 100 + $i, 'options'));
            $byContext[] = implode(',', QuizOrderShuffler::seededShuffle($options, 11, 101, 'context-'.$i));
        }
        $this->assertGreaterThan(1, count(array_unique($byAttempt)), 'Berbeda antar-percobaan');
        $this->assertGreaterThan(1, count(array_unique($byQuestion)), 'Berbeda antar-soal dalam percobaan yang sama');
        $this->assertGreaterThan(1, count(array_unique($byContext)), 'Berbeda antar-konteks (opsi/menjodohkan/mengurutkan)');
    }
}
