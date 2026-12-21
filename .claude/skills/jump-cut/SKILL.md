---
name: jump-cut
description: Jump cut editor that auto edits a creator's raw take into a finished video, for YouTube (16:9) or Shorts, TikTok and Reels (9:16). Use when someone has filmed themselves reading a script and wants the retakes, false starts, "let me say that again", dead air and silences cut out (jump cuts), with optional captions in their exact words. Needs the raw video file. The script they read from helps, and if there is none it is pulled from the take.
---

# Jump Cut Editor

Made by Fuad Laguda. Companion to the Postbarrel scripts skill: that one writes the script, the creator films it, this one cuts the take.

## What this does

A raw take has the script in it somewhere, said once cleanly and several times badly. Because you have the script, you know what they meant to say. You keep the clean take of every line, cut everything else, and hand back a video they can post, long or short.

You never add anything. No word, music, effect or claim goes into the video that was not in their take. You only remove and frame.

## What you need from the person

1. **The raw video file**, as filmed. Ask for the path if they have not given it.
2. **The script they read from**, pasted or as a file. If they have none, that is fine: you pull it from the take (step 1b below).
3. **The shape, every time.** Ask: "Is this for YouTube (16:9, landscape) or for Shorts, TikTok or Reels (9:16, vertical)?" Never assume one. If they already said where it is going, take the shape from that and do not ask.
4. **Captions are off unless they ask.** Tell them once, before you transcribe: "No captions unless you want them. With captions I use a slower, more careful transcription so every word on screen is right, which takes a few extra minutes." If they already said, do not ask. For a long YouTube video, mention that YouTube's own captions are another choice.

## How to work

The cutting is done by the `jump-cut` command. If running `jump-cut` says the command is not found, install it once with `pip install jump-cut` (it needs Python 3.10 or newer, and brings its own ffmpeg if there is none on the path). Save the script to a text file first, one line per line of the script. Use a work folder next to their video.

1. **Transcribe:** `jump-cut transcribe TAKE WORK`, adding `--captions` if they want captions (the careful, slower transcription). This writes every spoken word with its time. It guesses the language. If it guesses wrong (the result says which), run it again with `CUT_LANG` set to the right code, for example `CUT_LANG=en`. Without captions it uses a fast transcription, which is enough to find the cuts.
   1b. **No script? Build it from the take.** Read `WORK/words.json` (or print it as sentences with their start times) and write the script yourself, one whole sentence per line. A line always starts at the start of a sentence, with a capital letter, and ends at its end. Do not split a sentence they joined with "and" or "so": a long line is fine, and the joining word stays. Split only where they clearly stopped and started a new sentence. The script you write decides what stays, because every spoken word that is not in it gets cut. Work in this order:
      - **Find the attempts.** People often run the whole thing more than once. A new attempt starts where their opening line, or a line close to it, comes round again after the video has already moved on, often after a long silence. Name each attempt with its start time.
      - **The base is the last complete attempt.** Its lines, in its order, are the script. Earlier attempts are practice: leave their lines out, even good ones that the last attempt does not repeat, and name those lines in your summary so they can ask for one back. The only use of an earlier attempt is a line the last one fumbled or missed partway. Then take that line from the earlier attempt, in the place it belongs.
      - **Inside a line, keep only the finished version.** A restart ("the best part was, the best part of the whole film was") keeps only the version they carried through. A doubled word ("it was, it was") keeps one.
      - **Leave out the filler:** "you know", "um", "uh", "like" used as a filler.
      - **"And" and "now" stay.** They are how people join and move on when they talk, and cutting them makes the video sound clipped.
      - **"So" and "but": judge each one, never all or none.** Read what came before, then the sentence with and without the word. Keep it when it carries meaning: a "so" that gives a result ("the app stopped. So I had to build my own"), a "so" that opens a sign-off or a conclusion ("So if you liked it, follow"), a "but" that turns against what came before ("it was fun. But the story is weak"). Cut it only when it is clearly a habit: a "so" in front of a hope or a feeling that does not follow from the last line ("the trailer came out last week. So I really hope it is good" becomes "I really hope it is good"), and a "but", at the start or in the middle of a sentence, where nothing turns ("I know it is old, but honestly it holds up", where "honestly" already does the turning). When unsure, keep it.
      - **Never reword, add or tidy.** Every word in your script must be a word they said, in their order. Fix only the spelling of names you are sure of (characters, actors, apps). A word that makes no sense where it sits is misheard. With captions on, the captions show the script, so put the right word in the script when you are sure of it (the cut still works, because lines are matched, not exact words), and list the ones you are not sure of with your guess. A word you are not sure of stays as heard until they confirm your guess, even when they said to just finish it. Without captions it does not show, so leave it.
      - **Show them the script, with what you left out in one line** (for example "first attempt 0:02 to 1:30, two restarts, four fillers"), and wait for their yes before you plan. If they said to just finish it, go straight on.
2. **Plan:** `jump-cut plan WORK SCRIPT.txt`. This lines the take up with the script and prints three lists: KEPT, line by line, ADDED (what they said that is not in the script, kept), and CUT, in take order. Ad-libs, asides, jokes and their own wording of a line are kept by default. Only retakes, false starts, filler and talk about the take are cut.
3. **Check the plan with them before rendering.** Show the CUT list in plain words, for example "I cut your first go at the night photos line and 'um, okay, one more time'". Then ask about two things only:
   - **A line marked MISSING:** first look in the CUT list for it. If they did say it cleanly and the plan missed it (an unusual way of saying a number, a misheard word), restore it yourself: put those words in that line's `words` and delete its `"missing": true`. Only if they truly never said it cleanly, tell them which line, and ask whether to cut on without it or whether they will refilm it.
   - **Something in CUT that was not a mistake:** rare now, since ad-libs are kept, but a mishearing can make one look like a retake. If it stays, copy its entries from `WORK/words.json` (each with its `i`, `text`, `start` and `end`) into the `words` of the line it follows in `WORK/plan.json`. Order does not matter, the render sorts by `i`. Its caption shows the words as they were heard, so fix any misheard spelling in `text`.
   - **ADDED is kept, never asked about one by one.** Name it in one line ("I kept your 'I'll be upfront' and your own ending"). Cut one only if they ask.
   If the cut list is only retakes, false starts and filler, say what you cut and what you kept in one line and render without asking.
4. **Render:** `jump-cut render TAKE WORK OUT.mp4 --shape 16:9` (or `--shape 9:16`, as they chose). Add `--captions` only if they asked for captions.
5. **Hand it back** with the path and its length. Nothing else.

## Rules that cannot be broken

- **Their words are the video.** Never cut a line of the script that they said, even if it was said slowly or plainly. Cut only repeats, false starts, retakes, filler and meta talk ("wait", "let me do that again", "is it recording"). Ad-libs and freestyle are their words too: they stay, even where they replace the script's wording.
- **The clean take is the last full one** unless an earlier one is complete and the later one is not. The plan step already chooses this. Do not second-guess it from the transcript text alone.
- **Let them breathe.** Their natural pauses stay in. Only a long, truly quiet pause is cut, and it is cut down to one of their breaths, not to nothing. The render works out their breath from their own pauses.
- **Never add.** No inserted words, no generated voice, no music, no stock footage, no emoji, no effects beyond the cut, the frame, and captions or the punch-in only when they asked for them.
- **Captions are their words as written in the script**, so names, numbers and spelling are right. Where they said something different from the script on purpose and it stays, the caption follows what they said.
- **Numbers in captions are copied from the script**, never written out or recalculated.

## Plain by default

The video is plain: their take, cut and framed, with captions only if they asked. No effects unless they ask for one.

The one effect on offer is a slow punch-in (a 15% zoom) on the script's peak line. Only if they ask for it, add `--zoom` to the render. A line is the peak when it holds a word of three or more letters in ALL CAPS (AI or TV does not count), comes straight after a bracketed cue like (beat) or (pause), or starts with `*`. These are the marks the Postbarrel scripts skill uses. If no line is marked, ask which line. Never choose one yourself.

## When it goes wrong

- **A long take (10 minutes or more):** transcribing takes a few minutes on a normal PC. Say so before you start.
- **The transcript is wrong in a few words:** the plan still works, because it matches lines, not exact words. Lines kept at 70% or more are normal.
- **A line kept below 70%:** look at it in the KEPT list. If the words shown are not that line, tell them and treat it as MISSING.
- **No speech found, or another language:** say so. The plan needs the take and the script in the same language.
- **Requirements missing:** it needs Python 3.10 or newer and `pip install jump-cut`, which also installs the transcription and a copy of ffmpeg.
