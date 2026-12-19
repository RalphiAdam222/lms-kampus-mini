<?php

namespace App\Services;

/**
 * Pengacakan urutan soal/opsi quiz.
 *
 * Urutan soal dibuat sekali saat percobaan dimulai dengan Fisher–Yates
 * memakai random_int() (CSPRNG), lalu disimpan di quiz_attempts.question_order
 * sehingga stabil selama percobaan itu (refresh/autosave/hasil tidak berubah),
 * tetapi berbeda antar-mahasiswa dan antar-percobaan. Bila pengacakan aktif
 * dan soal >= 2, urutan hasil tidak pernah sama persis dengan urutan master
 * dosen, jadi nomor soal yang dilihat mahasiswa tidak selalu soal yang sama.
 *
 * Urutan opsi/pasangan/item diacak deterministik dari seed
 * (attempt_id, question_id, konteks): stabil di dalam satu percobaan,
 * berbeda antar-percobaan dan antar-soal. Penilaian selalu berdasarkan
 * question_id/option_id, sehingga urutan tampil tidak memengaruhi skor.
 */
class QuizOrderShuffler
{
    /**
     * Urutan ID soal untuk satu percobaan.
     *
     * @param  array<int, int>  $masterOrder  ID soal sesuai urutan dosen.
     * @return array<int, int> Permutasi dari $masterOrder.
     */
    public static function questionOrder(array $masterOrder, bool $shuffle): array
    {
        $masterOrder = array_values($masterOrder);
        if (! $shuffle || count($masterOrder) < 2) {
            return $masterOrder;
        }

        for ($try = 0; $try < 20; $try++) {
            $order = self::secureShuffle($masterOrder);
            if ($order !== $masterOrder) {
                return $order;
            }
        }

        // Cadangan yang tetap menjamin berbeda dari urutan master:
        // rotasi acak sejauh 1..n-1 posisi (ID soal unik).
        $offset = random_int(1, count($masterOrder) - 1);

        return array_merge(
            array_slice($masterOrder, $offset),
            array_slice($masterOrder, 0, $offset)
        );
    }

    /**
     * Acak item secara deterministik per percobaan + soal + konteks.
     * Hasil sama untuk argumen yang sama (stabil saat refresh/autosave),
     * berbeda untuk percobaan/soal lain, dan tidak sama persis dengan
     * urutan asal bila item >= 2 (mis. item "mengurutkan" tidak tampil
     * dalam urutan jawaban yang benar).
     *
     * @template T
     *
     * @param  iterable<T>  $items
     * @return array<int, T>
     */
    public static function seededShuffle(iterable $items, int $attemptId, int $questionId, string $context): array
    {
        $items = is_array($items) ? array_values($items) : array_values(iterator_to_array($items));
        if (count($items) < 2) {
            return $items;
        }

        $state = self::seed($attemptId, $questionId, $context);
        $order = $items;
        for ($i = count($order) - 1; $i > 0; $i--) {
            $j = self::nextInt($state, $i + 1);
            [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
        }

        if ($order === $items) {
            // Geser satu posisi agar tidak identik dengan urutan asal.
            $order[] = array_shift($order);
        }

        return $order;
    }

    /** Fisher–Yates dengan random_int() (kriptografis aman). */
    private static function secureShuffle(array $items): array
    {
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }

        return $items;
    }

    private static function seed(int $attemptId, int $questionId, string $context): int
    {
        $hash = hash('sha256', $attemptId.':'.$questionId.':'.$context);
        $seed = (int) hexdec(substr($hash, 0, 8));

        return $seed === 0 ? 0x9E3779B9 : $seed;
    }

    /** Xorshift32: PRNG deterministik kecil, tanpa mengubah state global PHP. */
    private static function nextInt(int &$state, int $bound): int
    {
        $state ^= ($state << 13) & 0xFFFFFFFF;
        $state ^= $state >> 17;
        $state ^= ($state << 5) & 0xFFFFFFFF;
        $state &= 0xFFFFFFFF;

        return $state % $bound;
    }
}
