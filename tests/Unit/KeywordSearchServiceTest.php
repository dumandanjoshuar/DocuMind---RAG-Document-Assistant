<?php

use App\Services\KeywordSearchService;

// --- tokenize ---

test('tokenize extracts words of two or more characters', function () {
    $service = new KeywordSearchService;
    expect($service->tokenize('Hello world'))->toBe(['hello', 'world']);
});

test('tokenize lowercases terms', function () {
    $service = new KeywordSearchService;
    expect($service->tokenize('QUICK Brown FOX'))->toBe(['quick', 'brown', 'fox']);
});

test('tokenize removes stop words', function () {
    $service = new KeywordSearchService;
    $result = $service->tokenize('the quick fox');
    expect($result)->not->toContain('the')
        ->and($result)->toContain('quick')
        ->and($result)->toContain('fox');
});

test('tokenize ignores single-character words', function () {
    $service = new KeywordSearchService;
    expect($service->tokenize('a b go'))->toBe(['go']);
});

test('tokenize returns empty array for stop-word-only query', function () {
    $service = new KeywordSearchService;
    expect($service->tokenize('the and or'))->toBe([]);
});

// --- score ---

test('score returns zero when no terms match', function () {
    $service = new KeywordSearchService;
    expect($service->score('The sky is blue.', ['banana']))->toBe(0.0);
});

test('score is higher for more term occurrences', function () {
    $service = new KeywordSearchService;
    $high = $service->score('apple apple apple.', ['apple']);
    $low  = $service->score('apple and nothing else here in the text.', ['apple']);
    expect($high)->toBeGreaterThan($low);
});

test('score accumulates across multiple terms', function () {
    $service = new KeywordSearchService;
    $multi  = $service->score('fox jumped over fence.', ['fox', 'jumped']);
    $single = $service->score('fox jumped over fence.', ['fox']);
    expect($multi)->toBeGreaterThan($single);
});
