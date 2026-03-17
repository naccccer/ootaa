#!/usr/bin/env node
'use strict';

const fs = require('fs');
const path = require('path');

const ROOT = process.cwd();
const INCLUDE_DIRS = ['app', 'assets', 'views', 'includes', 'public', 'docs'];
const EXTENSIONS = new Set(['.php', '.js', '.css', '.md', '.sql', '.txt']);
const IGNORE_PARTS = new Set(['uploads', 'fonts', '.git', 'node_modules']);
const UI_LOCALE_FILES = [
    'assets/chat/js/modules/app-core.js',
    'assets/chat/js/modules/app-groups.js',
    'assets/chat/js/modules/app-profile.js',
];

// Common mojibake lead characters that appear when UTF-8 content is decoded incorrectly.
const BAD_PATTERN = /(?:\u00C3|\u00D8|\u00D9|\u00DA|\u00DB|\u00E2|\u00F0|\uFFFD)/u;
const QUESTION_RUN_PATTERN = /\?{3,}/u;

function walk(dir, out) {
    const entries = fs.readdirSync(dir, { withFileTypes: true });
    for (const entry of entries) {
        const abs = path.join(dir, entry.name);
        const rel = path.relative(ROOT, abs);

        if (entry.isDirectory()) {
            if ([...IGNORE_PARTS].some((part) => rel.split(path.sep).includes(part))) continue;
            walk(abs, out);
            continue;
        }

        const ext = path.extname(entry.name).toLowerCase();
        if (!EXTENSIONS.has(ext)) continue;
        out.push(abs);
    }
}

function findBadLines(content) {
    const lines = content.split(/\r?\n/);
    const bad = [];
    for (let i = 0; i < lines.length; i++) {
        if (BAD_PATTERN.test(lines[i])) {
            bad.push(i + 1);
        }
    }
    return bad;
}

function isLikelyEnglishUiLiteral(literal) {
    if (!/[A-Za-z]/.test(literal)) return false;

    // Skip technical/config strings and markup fragments.
    if (/[<>{}[\]=/_:\-.]/.test(literal)) return false;
    if (/^(use strict|success|error|hidden|dm|room|text|file|image|voice|action|on|off)$/i.test(literal)) return false;

    // If it has spaces, it's usually user-facing sentence/label.
    if (/\s/.test(literal)) return true;

    // Single-word title-case labels are likely user-facing.
    if (/^[A-Z][a-z]+$/.test(literal)) return true;

    return false;
}

function findLikelyEnglishUiLines(content) {
    const lines = content.split(/\r?\n/);
    const bad = [];
    const literalPattern = /'([^'\\]*(?:\\.[^'\\]*)*)'|"([^"\\]*(?:\\.[^"\\]*)*)"/g;

    for (let i = 0; i < lines.length; i++) {
        const line = lines[i];
        let m;
        let found = false;
        while ((m = literalPattern.exec(line)) !== null) {
            const literal = m[1] ?? m[2] ?? '';
            if (isLikelyEnglishUiLiteral(literal)) {
                found = true;
                break;
            }
        }
        if (found) bad.push(i + 1);
    }

    return bad;
}

const files = [];
for (const dir of INCLUDE_DIRS) {
    const abs = path.join(ROOT, dir);
    if (fs.existsSync(abs) && fs.statSync(abs).isDirectory()) {
        walk(abs, files);
    }
}

const findings = [];
const questionFindings = [];
for (const file of files) {
    const content = fs.readFileSync(file, 'utf8');
    const badLines = findBadLines(content);
    if (badLines.length) {
        findings.push({
            file: path.relative(ROOT, file),
            lines: badLines,
        });
    }

    const qLines = content
        .split(/\r?\n/)
        .map((line, idx) => ({ line, n: idx + 1 }))
        .filter((entry) => QUESTION_RUN_PATTERN.test(entry.line))
        .map((entry) => entry.n);
    if (qLines.length) {
        questionFindings.push({
            file: path.relative(ROOT, file),
            lines: qLines,
        });
    }
}

const localeFindings = [];
for (const rel of UI_LOCALE_FILES) {
    const abs = path.join(ROOT, rel);
    if (!fs.existsSync(abs)) continue;
    const content = fs.readFileSync(abs, 'utf8');
    const badLines = findLikelyEnglishUiLines(content);
    if (badLines.length) {
        localeFindings.push({ file: rel, lines: badLines });
    }
}

if (!findings.length && !questionFindings.length && !localeFindings.length) {
    console.log('OK: no mojibake patterns detected and UI locale checks passed.');
    process.exit(0);
}

if (findings.length) {
    console.error('Mojibake detected:');
    for (const item of findings) {
        console.error(`- ${item.file}: ${item.lines.join(', ')}`);
    }
}

if (questionFindings.length) {
    console.error('Corrupted placeholder text detected ("??"):');
    for (const item of questionFindings) {
        console.error(`- ${item.file}: ${item.lines.join(', ')}`);
    }
}

if (localeFindings.length) {
    console.error('Likely non-Farsi UI text detected:');
    for (const item of localeFindings) {
        console.error(`- ${item.file}: ${item.lines.join(', ')}`);
    }
}
console.error('Fix these issues before merge.');
process.exit(1);
