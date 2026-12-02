/**
 * Mathematics & Science Symbols Palette for Question Paper Maker
 * Inserts symbols cleanly at the cursor of the active/last-focused text input or textarea.
 */
(function (global) {
    'use strict';

    const SYMBOL_CATEGORIES = {
        algebra: {
            label: 'Algebra & Operators',
            symbols: [
                '±', '×', '÷', '≠', '≈', '≡', '≤', '≥', '∞', '∝',
                '√', '∛', '∜', '²', '³', 'ⁿ', '⁻¹', '½', '⅓', '⅔',
                '¼', '¾', '‰', '∑', '∏', '∣', '∤'
            ]
        },
        geometry: {
            label: 'Geometry & Greek',
            symbols: [
                '°', '∠', '△', '□', '▱', '⊥', '∥', '∦', '≅', '∼',
                '⊙', '⌒', 'π', 'θ', 'α', 'β', 'γ', 'δ', 'Δ', 'Σ',
                'Ω', 'μ', 'λ', 'φ', 'ρ', 'ω'
            ]
        },
        calculus: {
            label: 'Sets, Logic & Calculus',
            symbols: [
                '∈', '∉', '⊂', '⊄', '⊆', '⊇', '∪', '∩', '∅', 'ℕ',
                'ℤ', 'ℚ', 'ℝ', '∀', '∃', '⇒', '⇔', '∴', '∵', '∫',
                '∬', '∮', '∂', '∇', '→', '←', '↔', '′', '″'
            ]
        },
        scripts: {
            label: 'Subscripts & Chemistry',
            symbols: [
                '₀', '₁', '₂', '₃', '₄', '₅', '₆', '₇', '₈', '₉',
                '⁰', '¹', '⁴', '⁵', '⁶', '⁷', '⁸', '⁹', '⁺', '⁻',
                '⇌', '↑', '↓', '⟶', '℃', '℉', 'Å'
            ]
        }
    };

    function insertAtCursor(el, text) {
        if (!el || typeof el.value !== 'string') return false;
        const start = (typeof el.selectionStart === 'number') ? el.selectionStart : el.value.length;
        const end = (typeof el.selectionEnd === 'number') ? el.selectionEnd : el.value.length;
        const before = el.value.slice(0, start);
        const after = el.value.slice(end);
        el.value = before + text + after;
        const nextPos = start + text.length;
        el.focus();
        if (typeof el.setSelectionRange === 'function') {
            el.setSelectionRange(nextPos, nextPos);
        }
        el.dispatchEvent(new Event('input', { bubbles: true }));
        return true;
    }

    global.MathSymbolsHelper = {
        SYMBOL_CATEGORIES,
        insertAtCursor
    };
})(window);
