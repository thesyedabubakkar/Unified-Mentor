# Professional Calculator

This is a professional-grade calculator application built using HTML, CSS, and JavaScript. It provides basic arithmetic operations, a user-friendly interface, and responsiveness across various devices.

## Features:

*   **Basic Arithmetic Operations:** Perform addition, subtraction, multiplication, and division.
*   **Order of Operations:** Correctly follows BODMAS/BIDMAS rules.
*   **Real-time Display:** Shows the current input and ongoing calculation in real-time.
*   **Calculation History:** Keeps a record of past calculations, which can be re-used.
*   **Responsive Design:** Adapts to different screen sizes, from mobile devices to large desktop monitors.
*   **Keyboard Support:** Full functionality accessible via keyboard.
*   **Error Handling:** Displays an error message for invalid operations (e.g., division by zero).

## How to Use:

1.  **Clone the repository (or download the files):**
    ```bash
    git clone <repository_url>
    cd Calculator
    ```
    (Replace `<repository_url>` with the actual URL if this project were hosted on GitHub)

2.  **Open `index.html`:** Simply open the `index.html` file in your web browser. No server setup is required for local use.

3.  **Perform Calculations:**
    *   Click the number buttons (0-9) to enter digits.
    *   Click the decimal point button (`.`) for decimal numbers.
    *   Click the operator buttons (`+`, `-`, `×`, `÷`, `%`) to perform operations.
    *   Click the `C` button to clear the current input and reset the calculator.
    *   Click the `⌫` (backspace) button to delete the last digit.
    *   Click the `=` button to get the result of the calculation.

4.  **Using History:**
    *   The history panel on the left (on larger screens) will display your past calculations.
    *   Click on any history item to load its result into the calculator's display for further calculations.
    *   Click the `Clear` button in the history panel to clear all history.

5.  **Keyboard Shortcuts:**
    *   Numbers (0-9): Type digits.
    *   `.`: Decimal point.
    *   `+`, `-`, `*`, `/`, `%`: Operators.
    *   `Enter` or `=`: Calculate result.
    *   `Escape`: Clear all.
    *   `Backspace`: Delete last digit.

## Project Structure:

*   `index.html`: The main HTML file containing the calculator's structure.
*   `style.css`: Contains all the CSS rules for styling the calculator and ensuring responsiveness.
*   `script.js`: Implements the core calculator logic and handles user interactions.
*   `DEPLOYMENT.md`: Contains the detailed requirements for the calculator project.
*   `README.md`: This file, providing an overview and usage instructions.

## Comments in Code:

Clear and concise comments have been added to `script.js` to explain the functionality of different sections and complex logic.

## Testing:

The calculator has been tested thoroughly to ensure all basic arithmetic operations work as expected, and the UI responds correctly to various inputs and screen sizes. Error handling for division by zero has also been verified.