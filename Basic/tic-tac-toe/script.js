const cells = document.querySelectorAll('[data-cell]');
const gameboard = document.getElementById('gameboard');
const statusDisplay = document.getElementById('status');
const restartButton = document.getElementById('restartButton');
const playerVsPlayerBtn = document.getElementById('playerVsPlayerBtn');
const playerVsAiBtn = document.getElementById('playerVsAiBtn');
const scoreXDisplay = document.getElementById('scoreX');
const scoreODisplay = document.getElementById('scoreO');
const scoreTiesDisplay = document.getElementById('scoreTies');

let isPlayer_O_Turn = false;
const X_CLASS = 'x';
const O_CLASS = 'o';
const WINNING_COMBINATIONS = [
    [0, 1, 2],
    [3, 4, 5],
    [6, 7, 8],
    [0, 3, 6],
    [1, 4, 7],
    [2, 5, 8],
    [0, 4, 8],
    [2, 4, 6]
];

let scores = {
    X: 0,
    O: 0,
    Ties: 0
};

let gameMode = 'playerVsPlayer'; // 'playerVsPlayer' or 'playerVsAi'

// Initial setup
updateScoresDisplay();
startGame();

// Event Listeners
restartButton.addEventListener('click', startGame);
playerVsPlayerBtn.addEventListener('click', () => setGameMode('playerVsPlayer'));
playerVsAiBtn.addEventListener('click', () => setGameMode('playerVsAi'));

function setGameMode(mode) {
    gameMode = mode;
    playerVsPlayerBtn.classList.remove('active');
    playerVsAiBtn.classList.remove('active');
    if (mode === 'playerVsPlayer') {
        playerVsPlayerBtn.classList.add('active');
    } else {
        playerVsAiBtn.classList.add('active');
    }
    resetScores(); // Reset scores when game mode changes
    startGame();
}

function startGame() {
    isPlayer_O_Turn = false;
    cells.forEach(cell => {
        cell.innerText = '';
        cell.classList.remove(X_CLASS);
        cell.classList.remove(O_CLASS);
        cell.classList.remove('win');
        cell.removeEventListener('click', handleClick);
        cell.addEventListener('click', handleClick, { once: true });
    });
    setBoardHoverClass();
    statusDisplay.innerText = "Player X's turn";

    // If AI is first, make AI move
    if (gameMode === 'playerVsAi' && !isPlayer_O_Turn) {
        setTimeout(aiMove, 500); // Delay AI move for better UX
    }
}

function handleClick(e) {
    const cell = e.target;
    const currentClass = isPlayer_O_Turn ? O_CLASS : X_CLASS;

    // Only allow human player to click if it's their turn
    if (gameMode === 'playerVsAi' && currentClass === O_CLASS) {
        return; // Prevent human from playing as O in AI mode
    }

    placeMark(cell, currentClass);
    const winningCombination = checkWin(currentClass);
    if (winningCombination) {
        endGame(false, winningCombination);
    } else if (isDraw()) {
        endGame(true);
    } else {
        swapTurns();
        setBoardHoverClass();
        if (gameMode === 'playerVsAi' && isPlayer_O_Turn) {
            setTimeout(aiMove, 500); // Delay AI move
        }
    }
}

function endGame(draw, winningCombination) {
    if (draw) {
        statusDisplay.innerText = 'Draw!';
        scores.Ties++;
    } else {
        const winner = isPlayer_O_Turn ? "O" : "X";
        statusDisplay.innerText = `Player ${winner} Wins!`;
        scores[winner]++;
        winningCombination.forEach(index => {
            cells[index].classList.add('win');
        });
    }
    updateScoresDisplay();
    cells.forEach(cell => {
        cell.removeEventListener('click', handleClick);
    });
}

function isDraw() {
    return [...cells].every(cell => {
        return cell.classList.contains(X_CLASS) || cell.classList.contains(O_CLASS);
    });
}

function placeMark(cell, currentClass) {
    cell.classList.add(currentClass);
    cell.innerText = currentClass === X_CLASS ? 'X' : 'O';
}

function swapTurns() {
    isPlayer_O_Turn = !isPlayer_O_Turn;
    statusDisplay.innerText = `Player ${isPlayer_O_Turn ? "O" : "X"}'s turn`;
}

function setBoardHoverClass() {
    gameboard.classList.remove(X_CLASS);
    gameboard.classList.remove(O_CLASS);
    if (isPlayer_O_Turn) {
        gameboard.classList.add(O_CLASS);
    } else {
        gameboard.classList.add(X_CLASS);
    }
}

function checkWin(currentClass) {
    return WINNING_COMBINATIONS.find(combination => {
        return combination.every(index => {
            return cells[index].classList.contains(currentClass);
        });
    });
}

function updateScoresDisplay() {
    scoreXDisplay.innerText = scores.X;
    scoreODisplay.innerText = scores.O;
    scoreTiesDisplay.innerText = scores.Ties;
}

function resetScores() {
    scores.X = 0;
    scores.O = 0;
    scores.Ties = 0;
    updateScoresDisplay();
}

// AI Logic (Minimax Algorithm)
function aiMove() {
    // Get current board state
    const board = [...cells].map(cell => {
        if (cell.classList.contains(X_CLASS)) return X_CLASS;
        if (cell.classList.contains(O_CLASS)) return O_CLASS;
        return '';
    });

    const bestSpot = minimax(board, O_CLASS).index;
    const cellToClick = cells[bestSpot];

    // Simulate click on the best spot
    if (cellToClick && !cellToClick.classList.contains(X_CLASS) && !cellToClick.classList.contains(O_CLASS)) {
        cellToClick.click();
    }
}

function minimax(newBoard, player) {
    const availableSpots = newBoard.map((val, index) => val === '' ? index : null).filter(val => val !== null);

    // Check for terminal states
    if (checkWin(X_CLASS, newBoard)) {
        return { score: -10 }; // X (human) wins
    } else if (checkWin(O_CLASS, newBoard)) {
        return { score: 10 }; // O (AI) wins
    } else if (availableSpots.length === 0) {
        return { score: 0 }; // It's a tie
    }

    const moves = [];
    for (let i = 0; i < availableSpots.length; i++) {
        const move = {};
        move.index = availableSpots[i];
        newBoard[availableSpots[i]] = player;

        if (player === O_CLASS) {
            const result = minimax(newBoard, X_CLASS);
            move.score = result.score;
        } else {
            const result = minimax(newBoard, O_CLASS);
            move.score = result.score;
        }

        newBoard[availableSpots[i]] = ''; // Reset the board for next iteration
        moves.push(move);
    }

    let bestMove;
    if (player === O_CLASS) {
        let bestScore = -Infinity;
        for (let i = 0; i < moves.length; i++) {
            if (moves[i].score > bestScore) {
                bestScore = moves[i].score;
                bestMove = i;
            }
        }
    } else {
        let bestScore = Infinity;
        for (let i = 0; i < moves.length; i++) {
            if (moves[i].score < bestScore) {
                bestScore = moves[i].score;
                bestMove = i;
            }
        }
    }
    return moves[bestMove];
}

// Overload checkWin for minimax to work with a board array
function checkWin(player, board) {
    return WINNING_COMBINATIONS.find(combination => {
        return combination.every(index => {
            return board[index] === player;
        });
    });
}

