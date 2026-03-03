<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiLessonPlannerService
{
    private string $apiKey;

    public function __construct()
    {
        $this->apiKey = (string) config('services.gemini.api_key', '');
    }

    /**
     * @param  array<int, array{type:string,mimeType?:string,content?:string,name?:string}>  $customContent
     * @return array{text:string,grounding_chunks:array<int,mixed>}
     */
    public function generateLessonPlan(array $request, array $customContent = []): array
    {
        $planType = (string) ($request['planType'] ?? 'single');
        $language = (string) ($request['language'] ?? 'English');
        $grade = (string) ($request['grade'] ?? '');
        $duration = (string) ($request['duration'] ?? '45');
        $objectives = trim((string) ($request['objectives'] ?? ''));

        if ($planType === 'pbl') {
            $subjects = is_array($request['subjects'] ?? null) ? $request['subjects'] : [];
            $theme = (string) ($request['pblTheme'] ?? '');
            $objectiveSection = $objectives !== ''
                ? "Project Goals:\n{$objectives}"
                : 'Project Goals: Define 3-4 measurable project goals.';

            $prompt = <<<PROMPT
You are an expert in curriculum design and project-based learning.
Create a complete PBL unit plan in {$language}.

Grade: {$grade}
Integrated Subjects: %s
Theme / Driving Question: {$theme}
Duration: {$duration}
{$objectiveSection}

Output format (Markdown with clear headings):
1. Project Title
2. Driving Question
3. Learning Goals
4. Entry Event
5. Weekly Timeline and Milestones
6. Subject-wise Activity Breakdown
7. Final Product / Exhibition
8. Assessment Rubric
9. Differentiation and Inclusion Strategies
10. Reflection Questions
PROMPT;

            $payload = [
                'contents' => [[
                    'parts' => [[
                        'text' => sprintf($prompt, implode(', ', array_map('strval', $subjects))),
                    ]],
                ]],
                'tools' => [['googleSearch' => (object) []]],
            ];

            $response = $this->callModel('gemini-2.5-flash', $payload);

            return [
                'text' => $this->extractText($response),
                'grounding_chunks' => $response['candidates'][0]['groundingMetadata']['groundingChunks'] ?? [],
            ];
        }

        if ($planType === 'custom') {
            $objectiveSection = $objectives !== ''
                ? "Objectives:\n{$objectives}"
                : 'Objectives: Infer suitable learning objectives from the uploaded content.';

            $instruction = <<<PROMPT
You are an expert teacher trainer.
Create a complete lesson plan in {$language} from the uploaded files.

Grade: {$grade}
Duration: {$duration} minutes
{$objectiveSection}

Output in Markdown with these headings:
1. Topic
2. Objectives
3. Materials
4. Procedure with timings
5. Interactive Activity
6. Assessment
7. Homework / Extension
PROMPT;

            $parts = [['text' => $instruction]];

            foreach ($customContent as $file) {
                if (($file['type'] ?? '') === 'text' && ! empty($file['content'])) {
                    $name = (string) ($file['name'] ?? 'uploaded-file');
                    $parts[] = [
                        'text' => "\n--- File: {$name} ---\n".(string) $file['content'],
                    ];
                }

                if (($file['type'] ?? '') === 'image' && ! empty($file['content']) && ! empty($file['mimeType'])) {
                    $parts[] = [
                        'inlineData' => [
                            'mimeType' => (string) $file['mimeType'],
                            'data' => (string) $file['content'],
                        ],
                    ];
                }
            }

            $payload = [
                'contents' => [[
                    'parts' => $parts,
                ]],
            ];

            $response = $this->callModel('gemini-2.5-flash', $payload);

            return [
                'text' => $this->extractText($response),
                'grounding_chunks' => [],
            ];
        }

        // Single-lesson plan
        $subject = (string) ($request['subject'] ?? '');
        $topic = (string) ($request['topic'] ?? '');
        $slos = is_array($request['slos'] ?? null) ? $request['slos'] : [];
        $objectiveSection = $objectives !== ''
            ? "Objectives:\n{$objectives}"
            : (! empty($slos)
                ? "Student Learning Outcomes:\n- ".implode("\n- ", array_map('strval', $slos))
                : 'Student Learning Outcomes: Define 2-3 measurable SLOs.');

        $singlePrompt = <<<PROMPT
You are an expert lesson planner.
Create a highly practical and classroom-ready lesson plan in {$language}.

Grade: {$grade}
Subject: {$subject}
Topic: {$topic}
Duration: {$duration} minutes
{$objectiveSection}

Output in Markdown with these headings:
1. Lesson Title
2. SLOs / Objectives
3. Materials
4. Lesson Procedure with Time Blocks
5. Student-centered Interactive Activity
6. Assessment Questions
7. Homework / Practice
8. Teacher Reflection Notes
PROMPT;

        $singlePayload = [
            'contents' => [[
                'parts' => [[
                    'text' => $singlePrompt,
                ]],
            ]],
            'tools' => [['googleSearch' => (object) []]],
        ];

        $singleResponse = $this->callModel('gemini-2.5-flash', $singlePayload);

        return [
            'text' => $this->extractText($singleResponse),
            'grounding_chunks' => $singleResponse['candidates'][0]['groundingMetadata']['groundingChunks'] ?? [],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function generatePresentation(string $lessonPlan, bool $includeImages): array
    {
        $slides = $this->generatePresentationStructure($lessonPlan, $includeImages);

        if (! $includeImages) {
            return $slides;
        }

        foreach ($slides as $index => $slide) {
            $prompt = trim((string) ($slide['imagePrompt'] ?? ''));
            if ($prompt === '') {
                continue;
            }

            try {
                $slides[$index]['imageUrl'] = $this->generateImageForSlide($prompt);
            } catch (\Throwable) {
                $slides[$index]['imageUrl'] = null;
            }
        }

        return $slides;
    }

    public function generateQuiz(string $lessonPlan, string $quizType): string
    {
        $prompt = <<<PROMPT
You are an expert assessment designer.
Create a {$quizType} quiz from this lesson plan.

Lesson Plan:
{$lessonPlan}

Requirements:
- 5 to 7 questions
- Suitable for the lesson grade level
- Clear answer key at the end
- Markdown formatting
PROMPT;

        $payload = [
            'contents' => [[
                'parts' => [[
                    'text' => $prompt,
                ]],
            ]],
        ];

        $response = $this->callModel('gemini-2.5-flash', $payload);

        return $this->extractText($response);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function generatePresentationStructure(string $lessonPlan, bool $withImages): array
    {
        $imageInstruction = $withImages
            ? "Include imagePrompt for every slide."
            : "Do not include imagePrompt.";

        $prompt = <<<PROMPT
Generate a presentation as valid JSON array from this lesson plan:
{$lessonPlan}

Return only JSON.
Each slide object must include:
- slideNumber (integer)
- title (string)
- content (string)
{$imageInstruction}
PROMPT;

        $payload = [
            'contents' => [[
                'parts' => [[
                    'text' => $prompt,
                ]],
            ]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
            ],
        ];

        $response = $this->callModel('gemini-2.5-flash', $payload);
        $raw = trim($this->extractText($response));

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Failed to parse presentation JSON from AI response.');
        }

        return array_values(array_filter(array_map(function ($slide): ?array {
            if (! is_array($slide)) {
                return null;
            }

            $normalized = [
                'slideNumber' => (int) ($slide['slideNumber'] ?? 0),
                'title' => (string) ($slide['title'] ?? ''),
                'content' => (string) ($slide['content'] ?? ''),
            ];

            if (array_key_exists('imagePrompt', $slide)) {
                $normalized['imagePrompt'] = (string) ($slide['imagePrompt'] ?? '');
            }

            return $normalized['slideNumber'] > 0 ? $normalized : null;
        }, $decoded)));
    }

    private function generateImageForSlide(string $prompt): string
    {
        $payload = [
            'contents' => [[
                'parts' => [[
                    'text' => $prompt,
                ]],
            ]],
            'generationConfig' => [
                'responseModalities' => ['IMAGE', 'TEXT'],
            ],
        ];

        $response = $this->callModel('gemini-2.5-flash-image', $payload);
        $parts = $response['candidates'][0]['content']['parts'] ?? [];

        foreach ($parts as $part) {
            $inline = $part['inlineData'] ?? null;
            if (! is_array($inline) || empty($inline['data'])) {
                continue;
            }

            $mime = (string) ($inline['mimeType'] ?? 'image/png');

            return 'data:'.$mime.';base64,'.(string) $inline['data'];
        }

        throw new RuntimeException('No image was returned by Gemini.');
    }

    /**
     * @return array<string, mixed>
     */
    private function callModel(string $model, array $payload): array
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY is missing. Set it in your .env file.');
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $response = Http::timeout(180)
            ->asJson()
            ->post($url.'?key='.$this->apiKey, $payload);

        if (! $response->successful()) {
            $json = $response->json();
            $message = $json['error']['message'] ?? $response->body();
            throw new RuntimeException('Gemini API error: '.$message);
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException('Invalid response from Gemini API.');
        }

        return $json;
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function extractText(array $response): string
    {
        $parts = $response['candidates'][0]['content']['parts'] ?? [];

        $text = '';
        foreach ($parts as $part) {
            if (! empty($part['text']) && is_string($part['text'])) {
                $text .= $part['text'];
            }
        }

        $text = trim($text);
        if ($text === '') {
            throw new RuntimeException('Gemini returned an empty response.');
        }

        return $text;
    }
}

