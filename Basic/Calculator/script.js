// Calculator State
let currentInput = '';
let previousInput = '';
let operator = '';
let shouldResetDisplay = false;
let history = [];

// DOM Elements
const calculationDisplay = document.getElementById('calculation');
const resultDisplay = document.getElementById('result');
const historyContent = document.getElementById('historyContent');

// Initialize calculator
document.addEventListener('DOMContentLoaded', function() {
    updateDisplay();
    loadHistory();
});

// Number input
function appendNumber(number) {
    if (shouldResetDisplay) {
        currentInput = '';
        shouldResetDisplay = false;
    }
    currentInput += number;
    updateDisplay();
}

// Decimal point
function appendDecimal() {
    if (shouldResetDisplay) {
        currentInput = '0';
        shouldResetDisplay = false;
    }
    if (currentInput === '') {
        currentInput = '0';
    }
    if (!currentInput.includes('.')) {
        currentInput += '.';
    }
    updateDisplay();
}

// Operations
function operation(op) {
    if (currentInput === '' && previousInput === '') return;

    if (previousInput !== '' && currentInput !== '' && operator !== '') {
        calculate();
    }

    if (op === '-') op = '−';

    operator = op;
    previousInput = currentInput || previousInput;
    currentInput = '';

    updateCalculationDisplay();
}

// Calculate result
function calculate() {
    if (previousInput === '' || operator === '') return;

    let prev = parseFloat(previousInput);
    let current = parseFloat(currentInput) || 0;
    let result;
    let calculationString = formatNumber(previousInput) + ' ' + operator + ' ' + formatNumber(current);

    try {
        switch (operator) {
            case '+':
                result = prev + current;
                break;
            case '−':
            case '-':
                result = prev - current;
                break;
            case '×':
                result = prev * current;
                break;
            case '÷':
                if (current === 0) {
                    throw new Error('Cannot divide by zero');
                }
                result = prev / current;
                break;
            case '%':
                result = prev % current;
                break;
            default:
                return;
        }

        addToHistory(calculationString, result);

        currentInput = result.toString();
        operator = '';
        previousInput = '';
        shouldResetDisplay = true;

    } catch (error) {
        currentInput = 'Error';
        resultDisplay.classList.add('error');
        setTimeout(() => {
            resultDisplay.classList.remove('error');
            clearAll();
        }, 4000); // Increased duration to 4 seconds
    }

    updateDisplay();
}

// Clear functions
function clearAll() {
    currentInput = '';
    previousInput = '';
    operator = '';
    shouldResetDisplay = false;
    updateDisplay();
}

function backspace() {
    if (currentInput.length > 0) {
        currentInput = currentInput.slice(0, -1);
        updateDisplay();
    }
}

// Display functions
function updateDisplay() {
    resultDisplay.textContent = formatNumber(currentInput) || '0';
    updateCalculationDisplay();
    adjustFontSize(); // Call adjustFontSize after updating display
}

function updateCalculationDisplay() {
    let calculation = '';
    if (previousInput !== '') {
        calculation += formatNumber(previousInput);
    }
    if (operator !== '') {
        calculation += ' ' + operator + ' ';
    }
    calculation += formatNumber(currentInput); // Add current input to calculation display
    calculationDisplay.textContent = calculation;
}

function formatNumber(num) {
    if (num === '' || num === 'Error') return num;
    let number = parseFloat(num);
    if (isNaN(number)) return num;
    return number.toLocaleString();
}

// Dynamic font size adjustment for result display
function adjustFontSize() {
    const maxFontSize = 48; // Initial font size from CSS
    const minFontSize = 20; // Minimum font size to allow
    const displayWidth = resultDisplay.offsetWidth; // Get the width of the display area
    let currentFontSize = maxFontSize;

    // Reset font size to max before checking overflow
    resultDisplay.style.fontSize = `${maxFontSize}px`;

    // Check if content overflows and reduce font size until it fits or reaches minFontSize
    while (resultDisplay.scrollWidth > displayWidth && currentFontSize > minFontSize) {
        currentFontSize--;
        resultDisplay.style.fontSize = `${currentFontSize}px`;
    }
}

// Keyboard support
document.addEventListener('keydown', function(event) {
    const key = event.key;
    if (key >= '0' && key <= '9') {
        appendNumber(key);
    } else if (key === '.') {
        appendDecimal();
    } else if (key === '+') {
        operation(key);
    } else if (key === '-') {
        operation('−');
    } else if (key === '*') {
        operation('×');
    } else if (key === '/') {
        event.preventDefault();
        operation('÷');
    } else if (key === 'Enter' || key === '=') {
        event.preventDefault();
        calculate();
    } else if (key === 'Escape') {
        clearAll();
    } else if (key === 'Backspace') {
        backspace();
    }
});

// History functions
function addToHistory(calculation, result) {
    const historyItem = {
        calculation: calculation,
        result: formatNumber(result.toString()),
        timestamp: new Date().toLocaleTimeString()
    };
    history.unshift(historyItem);
    if (history.length > 50) {
        history = history.slice(0, 50);
    }
    updateHistoryDisplay();
    saveHistory();
}

function updateHistoryDisplay() {
    if (history.length === 0) {
        historyContent.innerHTML = '<div class="history-item"><div class="history-calculation">No calculations yet</div></div>';
        return;
    }
    historyContent.innerHTML = history.map(item => `
        <div class="history-item" onclick="useHistoryResult('${item.result}')">
            <div class="history-calculation">${item.calculation}</div>
            <div class="history-result">= ${item.result}</div>
        </div>
    `).join('');
}

function useHistoryResult(result) {
    currentInput = result.replace(/,/g, '');
    shouldResetDisplay = true;
    updateDisplay();
}

function clearHistory() {
    history = [];
    updateHistoryDisplay();
    saveHistory();
}

function saveHistory() {
    localStorage.setItem('calculatorHistory', JSON.stringify(history));
}

function loadHistory() {
    const saved = localStorage.getItem('calculatorHistory');
    if (saved) {
        history = JSON.parse(saved);
        updateHistoryDisplay();
    }
}

// Initialize display
updateDisplay();
