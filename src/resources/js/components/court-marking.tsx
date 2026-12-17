export function CourtMarking({ className }: { className: string }) {
    return (
        <svg aria-hidden="true" viewBox="0 0 240 360" fill="none" stroke="currentColor" className={className}>
            <rect x="6" y="6" width="228" height="348" rx="2" />
            <path d="M6 180H234 M55 6a65 65 0 0 0 130 0 M55 354a65 65 0 0 1 130 0" />
            <circle cx="120" cy="180" r="40" />
            <circle cx="120" cy="180" r="3" fill="currentColor" />
        </svg>
    );
}
