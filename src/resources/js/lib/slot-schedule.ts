export type SlotState = 'available' | 'booked' | 'blocked' | 'past';
export type Slot = { hour: string; state: SlotState };

type CourtHours = { opens_at: string; closes_at: string };
export type Occupancy = { booked: string[]; blocked: string[] };

export function operatingHours(court: CourtHours): string[] {
    const opens = Number(court.opens_at.slice(0, 2));
    const closes = Number(court.closes_at.slice(0, 2));

    return Array.from({ length: closes - opens }, (_, index) => hourLabel(opens + index));
}

export function buildSlots(court: CourtHours, currentTime: string | null, occupancy: Occupancy): Slot[] {
    return operatingHours(court).map(hour => {
        if (currentTime && hour <= currentTime) return { hour, state: 'past' };
        if (occupancy.blocked.includes(hour)) return { hour, state: 'blocked' };
        if (occupancy.booked.includes(hour)) return { hour, state: 'booked' };

        return { hour, state: 'available' };
    });
}

export function hourLabel(hour: number): string {
    return String(hour).padStart(2, '0') + ':00';
}

export function endLabel(hour: number): string {
    return String(hour).padStart(2, '0') + '.00';
}
