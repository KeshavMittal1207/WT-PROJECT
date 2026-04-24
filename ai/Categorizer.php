<?php
// ai/Categorizer.php

class Categorizer {
    private static array $dict = [
        'Electrical' => [
            'words'   => ['fan','light','switch','electricity','power','socket','wire','spark','bulb','voltage','electric','bijli','current','fuse','mcb','wiring','plug','shock','trip','tripping'],
            'base_priority' => 3
        ],
        'Plumbing' => [
            'words'   => ['water','pipe','leak','drain','tap','flush','overflow','pump','sink','basin','toilet','pani','drip','blockage','blocked','clog','geyser','shower','bathroom'],
            'base_priority' => 3
        ],
        'Sanitation' => [
            'words'   => ['clean','dirt','dustbin','garbage','smell','waste','hygiene','sweep','mosquito','cockroach','rat','pest','dirty','stink','odour','odor','fungus','mold'],
            'base_priority' => 2
        ],
        'Furniture' => [
            'words'   => ['chair','table','desk','bed','almirah','door','window','cupboard','shelf','broken','furniture','lock','hinge','handle','rack','wardrobe','mattress','pillow'],
            'base_priority' => 1
        ],
        'Network/IT' => [
            'words'   => ['wifi','internet','network','router','connection','slow','disconnected','cable','lan','bandwidth','ip','dns','ethernet','broadband'],
            'base_priority' => 2
        ],
        'Security' => [
            'words'   => ['lock','cctv','camera','theft','danger','unsafe','security','gate','emergency','fire','smoke','alarm','break','intruder','missing'],
            'base_priority' => 4
        ],
        'Laundry' => [
            'words'   => ['washing','laundry','machine','clothes','dryer','detergent','cloth','press','iron'],
            'base_priority' => 1
        ],
    ];

    private static array $urgencyWords = [
        'urgent','emergency','immediately','flooding','sparks','fire','shock','danger',
        'not working','broken','severe','critical','hazard','risk','please','asap','help'
    ];

    public static function categorize(string $text): array {
        $text   = mb_strtolower($text);
        // remove stop words
        $stops  = ['i','the','a','an','is','are','was','were','in','on','at','to','for','of','and','or','with','my','our'];
        $tokens = array_filter(preg_split('/\s+/', $text), fn($t) => !in_array($t, $stops) && strlen($t) > 1);

        $scores = [];
        foreach (self::$dict as $cat => $data) {
            $scores[$cat] = 0;
            foreach ($tokens as $token) {
                if (in_array($token, $data['words'])) $scores[$cat]++;
                // bigram partial match
                foreach ($data['words'] as $kw) {
                    if (strlen($kw) > 4 && str_contains($token, substr($kw,0,4))) $scores[$cat] += 0.5;
                }
            }
        }

        $total = array_sum($scores);
        if ($total == 0) return ['category'=>'Uncategorized','confidence'=>0];

        arsort($scores);
        $best       = array_key_first($scores);
        $confidence = round(($scores[$best] / $total) * 100, 2);

        return [
            'category'   => $confidence >= 55 ? $best : 'Uncategorized',
            'confidence' => $confidence,
            'all_scores' => $scores,
        ];
    }

    public static function getBasePriority(string $category): int {
        return self::$dict[$category]['base_priority'] ?? 2;
    }

    public static function hasUrgency(string $text): bool {
        $text = mb_strtolower($text);
        foreach (self::$urgencyWords as $w) {
            if (str_contains($text, $w)) return true;
        }
        return false;
    }
}