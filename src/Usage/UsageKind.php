<?php

namespace Digitlimit\AiPlus\Usage;

enum UsageKind: string
{
    case Text = 'text';
    case Image = 'image';
    case Audio = 'audio';
    case Embeddings = 'embeddings';
    case Transcription = 'transcription';
    case Video = 'video';
}
