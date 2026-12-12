'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const teamButtons = document.querySelectorAll(
        '.team-selector-button[data-team-target]'
    );

    const teamPanels = document.querySelectorAll(
        '.team-content-panel'
    );

    if (!teamButtons.length || !teamPanels.length) {
        console.error('Team selector buttons or panels were not found.');
        return;
    }

    teamButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-team-target');
            const targetPanel = document.getElementById(targetId);

            if (!targetPanel) {
                console.error(
                    `No team panel was found with the ID: ${targetId}`
                );

                return;
            }

            teamButtons.forEach((teamButton) => {
                teamButton.classList.remove('active');
                teamButton.setAttribute('aria-selected', 'false');
            });

            teamPanels.forEach((panel) => {
                panel.classList.remove('active');
            });

            button.classList.add('active');
            button.setAttribute('aria-selected', 'true');

            targetPanel.classList.add('active');

            resetPlayerFilters(targetPanel);
        });
    });

    document.querySelectorAll('.team-content-panel').forEach((panel) => {
        const filterButtons = panel.querySelectorAll('.player-filter');
        const playerCards = panel.querySelectorAll('.player-card');

        filterButtons.forEach((filterButton) => {
            filterButton.addEventListener('click', () => {
                const selectedPosition =
                    filterButton.getAttribute('data-filter');

                filterButtons.forEach((button) => {
                    button.classList.remove('active');
                });

                filterButton.classList.add('active');

                playerCards.forEach((card) => {
                    const playerPosition =
                        card.getAttribute('data-position');

                    const shouldDisplay =
                        selectedPosition === 'all' ||
                        selectedPosition === playerPosition;

                    card.classList.toggle(
                        'is-hidden',
                        !shouldDisplay
                    );
                });
            });
        });
    });

    function resetPlayerFilters(panel) {
        const filterButtons = panel.querySelectorAll('.player-filter');
        const playerCards = panel.querySelectorAll('.player-card');

        filterButtons.forEach((filterButton) => {
            const isAllFilter =
                filterButton.getAttribute('data-filter') === 'all';

            filterButton.classList.toggle('active', isAllFilter);
        });

        playerCards.forEach((card) => {
            card.classList.remove('is-hidden');
        });
    }
});