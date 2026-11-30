import { useEffect, useRef, useState } from "react";
import { Head, usePage } from "@inertiajs/react";
import AppLayout from "@/Layouts/AppLayout";
import { BackLink } from "@/Components/BackLink";
import { DecisionForm } from "@/Components/invoices/review/DecisionForm";
import { DocumentViewer } from "@/Components/invoices/review/DocumentViewer";
import { EvidencePanel } from "@/Components/invoices/review/EvidencePanel";
import { KeyboardHints } from "@/Components/invoices/review/KeyboardHints";
import {
    isDecided,
    isUnconfirmed,
    needsReason,
} from "@/Components/invoices/review/lineStatus";
import { ReviewHeader } from "@/Components/invoices/review/ReviewHeader";
import { ReviewLineRow } from "@/Components/invoices/review/ReviewLineRow";
import { ReviewLinesTable } from "@/Components/invoices/review/ReviewLinesTable";
import { ReviewSummary } from "@/Components/invoices/review/ReviewSummary";
import { useLineDecisions } from "@/Components/invoices/review/useLineDecisions";
import { useReviewKeyboard } from "@/Components/invoices/review/useReviewKeyboard";
import { useTranslate } from "@/lib/useTranslate";
import type {
    Invoice,
    LineStatus,
    PageProps,
    ReviewLine,
    Vendor,
} from "@/types";

// Props from InvoiceReviewController
interface Props extends PageProps {
    invoice: Invoice;
    vendor: Vendor | null;
    lines: ReviewLine[];
    totalOvercharge: number;
    allPricesMatch: boolean;
    canApprove: boolean;
    canConfirmMatch: boolean;
}

export default function InvoiceReview({
    invoice,
    vendor,
    lines,
    totalOvercharge,
    allPricesMatch,
    canApprove,
    canConfirmMatch,
}: Props) {
    const t = useTranslate();
    const currency = invoice.currency === "ILS" ? "₪" : invoice.currency;
    const decisions = useLineDecisions(invoice.id);
    const { flash } = usePage<PageProps>().props;

    const [focused, setFocused] = useState(0);
    const [expanded, setExpanded] = useState<number | null>(null);
    const [showHints, setShowHints] = useState(false);
    const rows = useRef<(HTMLTableRowElement | null)[]>([]);

    const openLine = expanded === null ? undefined : lines[expanded];

    useEffect(() => {
        rows.current[focused]?.scrollIntoView({
            block: "nearest",
            behavior: "smooth",
        });
    }, [focused]);

    useReviewKeyboard({
        onNext: () => setFocused((i) => Math.min(i + 1, lines.length - 1)),
        onPrevious: () => setFocused((i) => Math.max(i - 1, 0)),
        onApprove: () => {
            const line = lines[focused];
            if (!line || !canApprove) return;

            const status = line.status as LineStatus;
            if (needsReason(status) || isUnconfirmed(status)) {
                setExpanded(focused);
            } else if (status === "matched") {
                decisions.approve(line);
            }
        },
        onOpen: () => {
            if (lines[focused] && canApprove) setExpanded(focused);
        },
        onToggleHints: () => setShowHints((shown) => !shown),
    });

    return (
        <AppLayout title={t("review.title")}>
            <Head
                title={`${t("review.title")} — ${invoice.original_filename ?? ""}`}
            />

            <BackLink
                href={`/invoices/${invoice.id}`}
                label={t("review.back_to_invoice")}
            />

            {flash?.success && (
                <div
                    role="status"
                    className="mb-3 rounded border border-success/40 bg-success-bg px-4 py-2 text-sm text-success"
                >
                    {flash.success}
                </div>
            )}

            {showHints && <KeyboardHints onClose={() => setShowHints(false)} />}

            {/* Split view: the original document beside the review panel */}
            <div
                className="flex items-start gap-6"
                style={{ minHeight: "calc(100vh - 10rem)" }}
            >
                <div className="sticky top-20 w-[40%] shrink-0">
                    <DocumentViewer
                        invoiceId={invoice.id}
                        path={invoice.file_path}
                        name={invoice.original_filename}
                    />
                </div>

                <div className="min-w-0 flex-1 space-y-4">
                    <ReviewHeader
                        invoice={invoice}
                        vendor={vendor}
                        currency={currency}
                        totalOvercharge={totalOvercharge}
                        allPricesMatch={allPricesMatch}
                        canApprove={canApprove}
                        onApproveAll={decisions.approveAllMatched}
                        bulkPending={decisions.bulkPending}
                        bulkError={decisions.bulkError}
                    />

                    <div className="rounded-lg border border-border bg-surface-raised">
                        <ReviewLinesTable>
                            {lines.map((line, index) => (
                                <ReviewLineRow
                                    key={line.id}
                                    line={line}
                                    number={index + 1}
                                    status={decisions.statusOf(line)}
                                    invoiceId={invoice.id}
                                    currency={currency}
                                    focused={index === focused}
                                    canApprove={canApprove}
                                    canConfirmMatch={canConfirmMatch}
                                    rowRef={(row) => {
                                        rows.current[index] = row;
                                    }}
                                    onToggle={() => {
                                        setFocused(index);
                                        setExpanded(
                                            index === expanded ? null : index,
                                        );
                                    }}
                                    onOpen={() => setExpanded(index)}
                                    onApprove={() => decisions.approve(line)}
                                />
                            ))}
                        </ReviewLinesTable>

                        {openLine && (
                            <div className="space-y-3 border-t border-border bg-surface px-4 py-4">
                                {!isDecided(decisions.statusOf(openLine)) &&
                                    canApprove && (
                                        <DecisionForm
                                            line={openLine}
                                            decisions={decisions}
                                        />
                                    )}
                                {openLine.evidence && (
                                    <EvidencePanel
                                        evidence={openLine.evidence}
                                        currency={currency}
                                    />
                                )}
                            </div>
                        )}
                    </div>

                    <ReviewSummary
                        invoiceId={invoice.id}
                        statuses={lines.map(decisions.statusOf)}
                    />
                </div>
            </div>
        </AppLayout>
    );
}
