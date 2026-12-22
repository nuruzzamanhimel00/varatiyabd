export type SlotProps = {
    propertyId: number;
};

/**
 * Wave 2 integration slot for the contact actions (call / WhatsApp / inquiry).
 * Intentionally logic-free: the engagement module exports the real component
 * and the lead swaps this placeholder for it on the details page.
 */
export function ContactActionsSlot({ propertyId }: SlotProps) {
    return <div data-slot="contact-actions" data-property-id={propertyId} />;
}

/**
 * Wave 2 integration slot for the favourite and report-listing controls.
 * Intentionally logic-free (see ContactActionsSlot).
 */
export function FavouriteReportSlot({ propertyId }: SlotProps) {
    return <div data-slot="favourite-report" data-property-id={propertyId} />;
}
