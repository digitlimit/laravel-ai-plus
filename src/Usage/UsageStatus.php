<?php

namespace Digitlimit\AiPlus\Usage;

enum UsageStatus: string
{
    /** Money held for a generation that has not finished yet. */
    case Reserved = 'reserved';

    /** Final cost of a finished generation. */
    case Settled = 'settled';

    /** A reservation that was given back because the generation failed. */
    case Released = 'released';
}
