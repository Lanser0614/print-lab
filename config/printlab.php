<?php

return [
    'redesign_v2_enabled' => (bool) env('REDESIGN_V2_ENABLED', false),
    'constructor_v2_enabled' => (bool) env('CONSTRUCTOR_V2_ENABLED', false),
    // AI Studio, the AI print panel in the editor and /api/generated-prints.
    'ai_enabled' => (bool) env('AI_ENABLED', false),
];
