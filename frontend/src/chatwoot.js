export function setChatBubbleVisible(visible, attempt = 0) {
    try {
        window.$chatwoot?.toggleBubbleVisibility?.(visible ? 'show' : 'hide');
    } catch {
        // Chatwoot throws when the widget holder is not in the document yet.
        if (attempt < 5) {
            window.setTimeout(() => setChatBubbleVisible(visible, attempt + 1), 200);
        }
    }
}
