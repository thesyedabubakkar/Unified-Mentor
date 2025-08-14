# Tic-Tac-Toe Game

## Project Description
This is an advanced implementation of the classic two-player Tic-Tac-Toe game, built using HTML, CSS, and JavaScript. This project goes beyond the basics, offering enhanced features and a robust AI opponent, making it a challenging and engaging experience.

## Project Objectives
-   **User-Friendly Interface:** Create an intuitive and visually appealing interface using HTML and CSS.
-   **Advanced Game Logic:** Implement comprehensive JavaScript logic for two-player mode, single-player mode against an AI, win condition checking, tie detection, and game state management.
-   **Responsive Design:** Ensure the game is fully responsive and provides an optimal experience across various devices, from mobile phones to desktop computers.
-   **Enhanced Features:** Introduce features like game mode selection, score tracking, and an unbeatable AI.

## Features

-   **Two Game Modes:**
    -   **Player vs. Player:** Classic Tic-Tac-Toe for two human players.
    -   **Player vs. AI:** Challenge an intelligent AI opponent.
-   **Unbeatable AI:** The AI opponent uses the Minimax algorithm to play optimally, making it impossible to beat (you can only draw or lose).
-   **Score Tracker:** Keeps track of wins for Player X, Player O (or AI), and ties across multiple rounds.
-   **Responsive Design:** The game board and interface adapt seamlessly to different screen sizes and orientations.
-   **Visual Feedback:** Winning combinations are highlighted, and clear status messages guide players through the game.
-   **New Game Button:** Easily reset the board to start a new round.

## Technologies Used

-   **HTML5:** For the game's structure and content.
-   **CSS3:** For styling, layout, and responsive design, utilizing modern techniques like `clamp()` and flexible units.
-   **JavaScript (ES6+):** For implementing all game logic, including turn management, win/tie conditions, AI (Minimax algorithm), and user interaction.

## How to Play

1.  **Clone the repository (or download the ZIP file):**
    ```bash
    git clone <repository_url>
    ```
2.  **Navigate to the project directory:**
    ```bash
    cd tic-tac-toe
    ```
3.  **Open `index.html`:** Simply open the `index.html` file in your preferred web browser.

### Game Modes:

-   **Player vs Player:** Click the "Player vs Player" button. Players take turns marking 'X' and 'O'.
-   **Player vs AI:** Click the "Player vs AI" button. You will play as 'X', and the AI will play as 'O'. The AI is designed to be unbeatable.

### Gameplay:

-   Click on an empty cell to make your move.
-   The status display will indicate whose turn it is and the game's outcome (Win, Tie).
-   The score board will update after each game.
-   Click the "New Game" button to start a fresh round.

## Code Quality

-   **Well-Organized:** Code is structured logically into separate HTML, CSS, and JavaScript files.
-   **Commented:** Key functions and complex logic (especially the Minimax algorithm) are commented for clarity.
-   **Maintainable:** Designed with readability and future enhancements in mind.
