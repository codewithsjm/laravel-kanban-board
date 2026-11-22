// Who is looking at a board right now. The board page joins the board's presence channel; Reverb answers with everyone
// already here, then tells us whenever someone joins or leaves.
document.addEventListener("alpine:init", () => {
    window.Alpine.data("boardPresence", (boardId) => ({
        people: [],

        init() {
            window.Echo.join(`board.${boardId}`)
                .here((users) => (this.people = users))
                .joining((user) => this.people.push(user))
                .leaving(
                    (user) => (this.people = this.people.filter((person) => person.id !== user.id)),
                );
        },

        // wire:navigate to another page: leave the channel, so the others see us go.
        destroy() {
            window.Echo.leaveChannel(`presence-board.${boardId}`);
        },
    }));
});
