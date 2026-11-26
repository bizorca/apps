# Sources: Financial Oracle

This modality is not built from public-domain tradition. It is built from one
living author's copyrighted work, used with his permission.

## The deck (Jassen's work, used verbatim)

- **Jassen Bowman, *Financial Reflections: 36 Prompts for a Calmer
  Relationship with Money*** (FinancialHypnosis.com, 2026), the finance edition
  of his Reflection Deck. Card names, readings, prompts ("Sit with this"), and
  keeplines are copied word for word from the deck's source files:
  - `Archipelago/hypnosis/website/apps/reflections/includes/cards.php`
  - `Archipelago/hypnosis/website/apps/reflections/includes/editions/finance.php`
  The same words are in the KDP paperback and on the printed decks. They are
  served live at financialhypnosis.com/reflections/?deck=finance.
- **The art**: the 36 watercolours in
  `Archipelago/writer/reflections/art/watercolor/`, as laid out on Jassen's
  Financial Reflections oracle tarot faces
  (`writer/reflections/dtc-tarot/finance/faces/`, 2026-11-13). Converted to
  WebP by `bin/build-oracle-art.py`; not redrawn.
- **The five-card check-in** takes its order from the deck's year-end review
  arc (`writer/reflections/includes/yearend.php` and the edition's stations).

Copyright Jassen Bowman. Do not reuse these words or images outside his own
properties.

## New writing (draft)

- `includes/meanings/or-messages.php`: 36 oracle messages, drafted by Claude
  on 2026-11-25 in Jassen's voice, for him to rewrite. No outside source.
- The spread position labels and lenses in `as_or_spreads()`: also new.

## Method

- The card of the day uses the same date-hash method as the I Ching's daily
  hexagram (`as_ic_daily()`), with its own salt.
