# Translation task: NACE 2.1-UA explanatory notes (EN → UK)

You are translating Eurostat's official explanatory notes for NACE Rev. 2.1 (2026 edition) into Ukrainian for the reference site kved.biz.ua. The Ukrainian national classification NACE 2.1-UA (Order of Derzhstat No. 191 of 28.10.2025, amended by No. 246 of 08.10.2026) is identical in structure to NACE Rev. 2.1. Derzhstat has NOT yet published official Ukrainian explanatory notes, so ours must be as close as possible to Derzhstat's own style and terminology. Accuracy is a reputation issue: no invented content, no omissions.

## Input
Your batch file is a JSON array. Each element has:
- `code`, `level` (SECTION/DIVISION/GROUP/CLASS)
- `title_ua_official`: the official Ukrainian title (do not translate the title, it is not part of the output)
- `en`: `desc` (list of paragraphs), `inc` ("This … includes:" items), `also` ("This … also includes:" items), `exc` ("This … excludes:" items). The English text is the SOURCE OF TRUTH.
- `kved2010_official_reference`: the official Derzhstat Ukrainian notes of the KVED-2010 predecessor code(s) (KVED-2010 = NACE Rev. 2). Use these as the terminology and phrasing model: when an English item means the same thing as a KVED-2010 item, reuse the KVED-2010 wording, adjusted only where the 2026 English text differs. The reference may contain import defects (a header glued to an item, a truncated item); ignore those defects.
- `our_old_ua_draft`: our earlier unofficial translation of an older edition. It is structurally broken and partly outdated, so use it only as a secondary phrasing hint, never as a source of content.

The full list of official Ukrainian titles for every code is in `nace_titles_official.json`, in the same folder as this file. Read it once at the start.

## Output format
For every input element, produce `"<code>": {"desc": [...], "inc": [...], "also": [...], "exc": [...]}`.

Hard rules (an automatic validator checks all of them):
1. Each list must have the SAME number of elements, in the SAME order, as the matching English list. One English item gives exactly one Ukrainian item. Never merge, split, drop or add items. Empty stays empty.
2. Nested sub-items: the English uses `\n• ` (and `\n  • ` for the second level) inside an item. Keep exactly the same `\n• ` / `\n  • ` markers and the same number of sub-items.
3. Every code reference (01, 01.1, 01.11, section letters in "section F") must appear unchanged. The set of numeric codes in your Ukrainian element must equal the set in the English element. Do not add codes that the English text does not have.
4. Fixed equivalents:
   - "see 47.25" → "див. 47.25"
   - "see division 10" → "див. розділ 10"
   - "see group 47.2" → "див. групу 47.2"
   - "see section F" → "див. секцію F"
   - "classified in class 81.30" → "класифікується в класі 81.30"
   - "n.e.c." → "н.в.і.у."
   - "e.g." → "наприклад,"
   - "i.e." → "тобто"
   - "etc." → "тощо"
   - "IMPLEMENTATION RULE" → "ПРАВИЛО ЗАСТОСУВАННЯ:"
   - section / division / group / class → секція / розділ / група / клас
5. Items continue the header "Цей клас включає:" / "Цей клас не включає:" / "Цей клас також включає:". Write them like Derzhstat's KVED-2010 notes: lowercase start, accusative/nominalised form (e.g. «роздрібну торгівлю…», «вирощування…», «діяльність…», «виробництво…»), no final period.
6. `desc` paragraphs are full sentences: «Цей клас включає…», «Ця група не включає…», «Цей розділ…», «Ця секція…».
7. When the English names an activity that matches an official title, use the official Ukrainian wording from `nace_titles_official.json`.
8. No English words may remain, except:
   - Latin scientific names (e.g. Capsicum spp.);
   - established abbreviations, given in Ukrainian form where one exists: ЄС, ООН, МВФ, ОЕСР, СОТ, ІКТ, СПГ, ЗНГ (LPG);
   - the Latin abbreviation in parentheses after a Ukrainian term, if it is commonly kept, e.g. «технологія розподіленого реєстру (DLT)».
   Use the standard Ukrainian professional term (блокчейн, хмарні обчислення, криптоактиви, etc.).
9. Use the apostrophe ' (U+0027) in Ukrainian words such as м'ясо, п'ять. Use modern Ukrainian orthography (2019). Do not use Russianisms.
10. Translate meaning precisely and completely. Do not summarise, do not add explanations, do not skip qualifiers ("whether or not", "except", "on a fee or contract basis" → «за винагороду або на договірній основі»).

## How to write the output (IMPORTANT: write in chunks)
Long single writes stall. Process the batch in order. After every 12–15 codes, write a chunk file with the Write tool:
`<scratch>/tr/out/batchNN_pMM.json`, where NN is your batch number and MM = 01, 02, 03 …

Each chunk file is one JSON object `{ "<code>": {...}, ... }`. It must be valid JSON: escape `"` inside strings as `\"`, and write newlines inside strings as `\n`.

After writing each chunk, validate it with:
`python <scratch>/tr/validate.py <scratch>/tr/out/batchNN_pMM.json`
Fix every error it reports and rewrite the chunk before moving on.

At the end, run `python <scratch>/tr/validate.py --batch NN`. It checks that all codes of your batch are present and that every chunk is valid. Report the result.

In your final message, report only:
- the codes covered;
- the validator result;
- any English passage you found ambiguous, with the choice you made (at most 10 lines).
