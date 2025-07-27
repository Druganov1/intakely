import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { Head } from '@inertiajs/react';
import axios from 'axios';
import { CheckCircle, Clock, Download, Eye, Maximize2, User, X, XCircle } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import SignatureCanvas from 'react-signature-canvas';

interface Intake {
    id: number;
    client_name: string;
    project_name: string;
    created_at: string;
    ai_processed_at: string;
    ai_pdf_path?: string;
    client_accepted_at?: string;
    // Add other fields as needed
}

interface Props {
    intake: Intake;
    pdfUrl: string;
    token: string;
}

export default function ReviewProposal({ intake, pdfUrl, token }: Props) {
    const [isLoading, setIsLoading] = useState(false);
    const [isPdfModalOpen, setIsPdfModalOpen] = useState(false);
    const [isSignatureModalOpen, setIsSignatureModalOpen] = useState(false);
    const [isSignatureValid, setIsSignatureValid] = useState(false);
    const [isApproved, setIsApproved] = useState(!!intake.client_accepted_at);
    const [isPdfRegenerating, setIsPdfRegenerating] = useState(false);
    const [currentPdfUrl, setCurrentPdfUrl] = useState(pdfUrl);
    const signatureRef = useRef<SignatureCanvas>(null);
    const pollingIntervalRef = useRef<NodeJS.Timeout | null>(null);

    // Handle scroll locking when modal is open
    useEffect(() => {
        if (isPdfModalOpen || isSignatureModalOpen) {
            // Disable scroll on body
            document.body.style.overflow = 'hidden';
            // Prevent scroll on the main container
            const mainContainer = document.querySelector('.min-h-screen');
            if (mainContainer) {
                (mainContainer as HTMLElement).style.overflow = 'hidden';
            }
        } else {
            // Re-enable scroll when modal is closed
            document.body.style.overflow = '';
            const mainContainer = document.querySelector('.min-h-screen');
            if (mainContainer) {
                (mainContainer as HTMLElement).style.overflow = '';
            }
        }

        // Cleanup function to ensure scroll is re-enabled
        return () => {
            document.body.style.overflow = '';
            const mainContainer = document.querySelector('.min-h-screen');
            if (mainContainer) {
                (mainContainer as HTMLElement).style.overflow = '';
            }
        };
    }, [isPdfModalOpen, isSignatureModalOpen]);

    // Cleanup polling interval on unmount
    useEffect(() => {
        return () => {
            if (pollingIntervalRef.current) {
                clearInterval(pollingIntervalRef.current);
            }
        };
    }, []);

    const startPollingForPdf = () => {
        setIsPdfRegenerating(true);

        // Start polling every 2 seconds
        pollingIntervalRef.current = setInterval(async () => {
            try {
                // Check job status using the new endpoint
                const response = await axios.get(`/api/intakes/${intake.id}/job-status?token=${token}`);

                if (response.data.success && response.data.isCompleted) {
                    // Job is completed, reload the page to get the updated PDF
                    setIsPdfRegenerating(false);

                    if (pollingIntervalRef.current) {
                        clearInterval(pollingIntervalRef.current);
                        pollingIntervalRef.current = null;
                    }

                    // Reload the page to get the updated PDF with signature
                    window.location.reload();
                }
            } catch (error) {
                // If there's an error, the job might still be running
                console.log('Job still running...');
            }
        }, 2000);

        // Stop polling after 60 seconds to prevent infinite polling
        setTimeout(() => {
            if (pollingIntervalRef.current) {
                clearInterval(pollingIntervalRef.current);
                pollingIntervalRef.current = null;
                setIsPdfRegenerating(false);
                console.log('Job timeout - reloading page');
                window.location.reload();
            }
        }, 60000);
    };

    const handleAccept = () => {
        setIsSignatureModalOpen(true);
    };

    const handleReject = () => {
        setIsLoading(true);
        // TODO: Implement reject logic
        setTimeout(() => setIsLoading(false), 1000);
    };

    const handleDownload = () => {
        // Create a temporary link to download the PDF
        const link = document.createElement('a');
        link.href = currentPdfUrl;
        link.download = `intake-report-${intake.id}.pdf`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };

    const openPdfModal = () => {
        setIsPdfModalOpen(true);
    };

    const closePdfModal = () => {
        setIsPdfModalOpen(false);
    };

    const closeSignatureModal = () => {
        setIsSignatureModalOpen(false);
        setIsSignatureValid(false);
        if (signatureRef.current) {
            signatureRef.current.clear();
        }
    };

    const handleSignatureChange = () => {
        if (signatureRef.current) {
            const isEmpty = signatureRef.current.isEmpty();
            setIsSignatureValid(!isEmpty);
        }
    };

    const clearSignature = () => {
        if (signatureRef.current) {
            signatureRef.current.clear();
            setIsSignatureValid(false);
        }
    };

    const handleFinalApproval = async () => {
        if (!isSignatureValid) return;

        setIsLoading(true);

        try {
            // Get signature as PNG
            const signatureData = signatureRef.current?.getCanvas().toDataURL('image/png');

            // Send to backend with token from props
            const response = await axios.post(`/api/intakes/${intake.id}/approve?token=${token}`, {
                signature: signatureData,
            });

            if (response.data.success) {
                // Close modal and update approval state
                closeSignatureModal();
                setIsApproved(true);

                // Start polling for the updated PDF instead of immediately reloading
                startPollingForPdf();
            }
        } catch (error) {
            console.error('Approval failed:', error);
            // TODO: Show error message
        } finally {
            setIsLoading(false);
        }
    };

    // Handle escape key to close modal
    useEffect(() => {
        const handleEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape' && (isPdfModalOpen || isSignatureModalOpen)) {
                if (isPdfModalOpen) closePdfModal();
                if (isSignatureModalOpen) closeSignatureModal();
            }
        };

        if (isPdfModalOpen || isSignatureModalOpen) {
            document.addEventListener('keydown', handleEscape);
        }

        return () => {
            document.removeEventListener('keydown', handleEscape);
        };
    }, [isPdfModalOpen, isSignatureModalOpen]);

    return (
        <>
            <Head title="Review Proposal" />

            <div className="min-h-screen bg-[#09090b]">
                <div className="container mx-auto max-w-7xl px-4 py-8">
                    {/* Header Section */}
                    <div className="mb-8">
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h1 className="text-3xl font-bold text-white">Bekijk Uw Voorstel</h1>
                                <p className="mt-2 text-gray-400">
                                    Hieronder vindt u het gegenereerde voorstel. U kunt dit direct accepteren of afwijzen.
                                </p>
                            </div>

                            <div className="flex items-center gap-2">
                                {isApproved ? (
                                    <Badge className="flex items-center gap-1 border-[hsla(0,0%,100%,.1)] bg-[#10B981] text-white">
                                        <CheckCircle className="h-3 w-3" />
                                        Voorstel Geaccepteerd
                                    </Badge>
                                ) : (
                                    <Badge className="flex items-center gap-1 border-[hsla(0,0%,100%,.1)] bg-[#18181b] text-gray-300">
                                        <Clock className="h-3 w-3" />
                                        In Afwachting van Beoordeling
                                    </Badge>
                                )}
                            </div>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-4 lg:gap-8">
                        {/* Main Content - PDF Viewer */}
                        <div className="lg:col-span-3">
                            <Card className="h-full border-0 bg-[#18181b]">
                                <CardHeader className="border-b border-[hsla(0,0%,100%,.1)]">
                                    <div className="flex items-center justify-between">
                                        <CardTitle className="flex items-center gap-2 text-white">
                                            <Eye className="h-5 w-5 text-gray-400" />
                                            Voorstel Voorvertoning
                                            {isPdfRegenerating && <Badge className="ml-2 bg-[#F59E0B] text-white">PDF Word Bijgewerkt...</Badge>}
                                        </CardTitle>
                                        <div className="flex items-center gap-2">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={openPdfModal}
                                                disabled={isPdfRegenerating}
                                                className="flex items-center gap-2 border-[hsla(0,0%,100%,.1)] text-gray-300 hover:bg-[#18181b] hover:text-white disabled:opacity-50"
                                            >
                                                <Maximize2 className="h-4 w-4" />
                                                Volledig Scherm
                                            </Button>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={handleDownload}
                                                disabled={isPdfRegenerating}
                                                className="flex items-center gap-2 border-[hsla(0,0%,100%,.1)] text-gray-300 hover:bg-[#18181b] hover:text-white disabled:opacity-50"
                                            >
                                                <Download className="h-4 w-4" />
                                                PDF Downloaden
                                            </Button>
                                        </div>
                                    </div>
                                </CardHeader>
                                <CardContent className="p-2 sm:p-4">
                                    {/* PDF Viewer */}
                                    <div className="h-[calc(100vh-16rem)] min-h-[500px] w-full overflow-hidden rounded-lg border border-[hsla(0,0%,100%,.1)] bg-[#09090b]">
                                        {currentPdfUrl ? (
                                            <iframe
                                                src={`${currentPdfUrl}#toolbar=1&navpanes=1&scrollbar=1&view=FitH`}
                                                className="h-full w-full"
                                                title="Voorstel PDF"
                                                style={{
                                                    border: 'none',
                                                    minWidth: '100%',
                                                    minHeight: '100%',
                                                    width: '100%',
                                                    height: '100%',
                                                }}
                                                allowFullScreen
                                            />
                                        ) : (
                                            <div className="flex h-full items-center justify-center">
                                                <div className="text-center">
                                                    <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-[#18181b]">
                                                        <Eye className="h-8 w-8 text-gray-400" />
                                                    </div>
                                                    <h3 className="mb-2 text-lg font-semibold text-gray-300">PDF Niet Beschikbaar</h3>
                                                    <p className="text-sm text-gray-500">De PDF kon niet worden geladen</p>
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        </div>

                        {/* Sidebar - Action Panel */}
                        <div className="space-y-4 lg:space-y-6">
                            {/* Proposal Info */}
                            <Card className="border-0 bg-[#18181b]">
                                <CardHeader className="border-b border-[hsla(0,0%,100%,.1)]">
                                    <CardTitle className="text-lg text-white">Voorstel Details</CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-4 p-6">
                                    <div className="flex items-center gap-3">
                                        <User className="h-4 w-4 text-gray-400" />
                                        <div>
                                            <p className="text-sm font-medium text-gray-300">Project</p>
                                            <p className="text-sm text-gray-400">{intake.project_name}</p>
                                        </div>
                                    </div>

                                    <div className="flex items-center gap-3">
                                        <Clock className="h-4 w-4 text-gray-400" />
                                        <div>
                                            <p className="text-sm font-medium text-gray-300">Aangemaakt</p>
                                            <p className="text-sm text-gray-400">
                                                {intake.ai_processed_at
                                                    ? new Date(intake.ai_processed_at).toLocaleDateString('nl-NL')
                                                    : 'Niet beschikbaar'}
                                            </p>
                                        </div>
                                    </div>

                                    {isApproved && (
                                        <div className="flex items-center gap-3">
                                            <CheckCircle className="h-4 w-4 text-[#10B981]" />
                                            <div>
                                                <p className="text-sm font-medium text-gray-300">Geaccepteerd</p>
                                                <p className="text-sm text-[#10B981]">
                                                    {intake.client_accepted_at
                                                        ? new Date(intake.client_accepted_at).toLocaleDateString('nl-NL')
                                                        : 'Onbekend'}
                                                </p>
                                            </div>
                                        </div>
                                    )}

                                    <Separator className="bg-[hsla(0,0%,100%,.1)]" />

                                    <div>
                                        <p className="mb-2 text-sm font-medium text-gray-300">Samenvatting</p>
                                        <p className="text-sm text-gray-400">
                                            Dit voorstel is gegenereerd op basis van uw vereisten en bevat gedetailleerde aanbevelingen voor uw
                                            project.
                                        </p>
                                    </div>
                                </CardContent>
                            </Card>

                            {/* Action Buttons */}
                            <Card className="border-0 bg-[#18181b]">
                                <CardHeader className="border-b border-[hsla(0,0%,100%,.1)]">
                                    <CardTitle className="text-lg text-white">Actie Ondernemen</CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-4 p-6">
                                    {isApproved ? (
                                        <div className="space-y-3">
                                            <div className="rounded-lg border border-[#10B981]/20 bg-[#10B981]/10 p-4 text-center">
                                                <CheckCircle className="mx-auto mb-2 h-8 w-8 text-[#10B981]" />
                                                <h3 className="font-semibold text-[#10B981]">Voorstel Geaccepteerd</h3>
                                                <p className="mt-1 text-sm text-gray-400">
                                                    U heeft dit voorstel succesvol geaccepteerd op{' '}
                                                    {intake.client_accepted_at
                                                        ? new Date(intake.client_accepted_at).toLocaleDateString('nl-NL')
                                                        : 'onbekende datum'}
                                                </p>
                                                {isPdfRegenerating && (
                                                    <div className="mt-3 flex items-center justify-center gap-2 text-sm text-[#F59E0B]">
                                                        <div className="h-4 w-4 animate-spin rounded-full border-b-2 border-[#F59E0B]"></div>
                                                        PDF wordt bijgewerkt met uw handtekening...
                                                    </div>
                                                )}
                                            </div>
                                        </div>
                                    ) : (
                                        <div className="space-y-3">
                                            <Button
                                                onClick={handleAccept}
                                                disabled={isLoading}
                                                className="flex w-full items-center gap-2 bg-[#10B981] text-white hover:bg-[#059669]"
                                                size="lg"
                                            >
                                                <CheckCircle className="h-5 w-5" />
                                                Voorstel Accepteren
                                            </Button>

                                            <Button
                                                onClick={handleReject}
                                                disabled={isLoading}
                                                className="flex w-full items-center gap-2 bg-[#EF4444] text-white hover:bg-[#DC2626]"
                                                size="lg"
                                            >
                                                <XCircle className="h-5 w-5" />
                                                Voorstel Afwijzen
                                            </Button>
                                        </div>
                                    )}

                                    {isLoading && (
                                        <div className="py-2 text-center">
                                            <div className="inline-block h-4 w-4 animate-spin rounded-full border-b-2 border-gray-400"></div>
                                            <span className="ml-2 text-sm text-gray-400">Verwerken...</span>
                                        </div>
                                    )}

                                    {!isApproved && (
                                        <div className="text-center text-xs text-gray-500">
                                            Door te accepteren bevestigt u dat u akkoord gaat met de inhoud van dit voorstel.
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        </div>
                    </div>
                </div>
            </div>

            {/* PDF Fullscreen Modal */}
            {isPdfModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/90 backdrop-blur-sm">
                    <div className="flex h-[98vh] w-[98vw] flex-col rounded-lg border border-[hsla(0,0%,100%,.1)] bg-[#18181b] shadow-2xl">
                        {/* Header */}
                        <div className="flex items-center justify-between border-b border-[hsla(0,0%,100%,.1)] bg-[#18181b] p-4">
                            <h2 className="text-lg font-semibold text-white">Voorstel PDF - Volledig Scherm Weergave</h2>
                            <div className="flex items-center gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={handleDownload}
                                    disabled={isPdfRegenerating}
                                    className="flex items-center gap-2 border-[hsla(0,0%,100%,.1)] text-gray-300 hover:bg-[#18181b] hover:text-white disabled:opacity-50"
                                >
                                    <Download className="h-4 w-4" />
                                    Downloaden
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={closePdfModal}
                                    className="flex items-center gap-2 border-[hsla(0,0%,100%,.1)] text-gray-300 hover:bg-[#18181b] hover:text-white"
                                >
                                    <X className="h-4 w-4" />
                                    Sluiten
                                </Button>
                            </div>
                        </div>

                        {/* PDF Content */}
                        <div className="w-full flex-1 overflow-hidden bg-white">
                            {currentPdfUrl ? (
                                <iframe
                                    src={`${currentPdfUrl}#toolbar=1&navpanes=1&scrollbar=1&view=FitH`}
                                    className="h-full w-full"
                                    title="Voorstel PDF Volledig Scherm"
                                    style={{
                                        border: 'none',
                                        minWidth: '100%',
                                        minHeight: '100%',
                                        width: '100%',
                                        height: '100%',
                                    }}
                                    allowFullScreen
                                />
                            ) : (
                                <div className="flex h-full items-center justify-center">
                                    <div className="text-center">
                                        <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-[#09090b]">
                                            <Eye className="h-8 w-8 text-gray-400" />
                                        </div>
                                        <h3 className="mb-2 text-lg font-semibold text-gray-300">PDF Niet Beschikbaar</h3>
                                        <p className="text-sm text-gray-500">De PDF kon niet worden geladen</p>
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            )}

            {/* Signature Approval Modal */}
            {isSignatureModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/90 backdrop-blur-sm">
                    <div className="flex w-[90vw] max-w-2xl flex-col rounded-lg border border-[hsla(0,0%,100%,.1)] bg-[#18181b] shadow-2xl">
                        {/* Header */}
                        <div className="flex items-center justify-between border-b border-[hsla(0,0%,100%,.1)] p-6">
                            <div>
                                <h2 className="text-xl font-semibold text-white">Voorstel Goedkeuren</h2>
                                <p className="mt-1 text-sm text-gray-400">Teken hieronder om het voorstel te accepteren</p>
                            </div>
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={closeSignatureModal}
                                className="flex items-center gap-2 border-[hsla(0,0%,100%,.1)] text-gray-300 hover:bg-[#18181b] hover:text-white"
                            >
                                <X className="h-4 w-4" />
                                Annuleren
                            </Button>
                        </div>

                        {/* Signature Content */}
                        <div className="space-y-6 p-6">
                            {/* Signature Canvas */}
                            <div className="space-y-4">
                                <div className="flex items-center justify-between">
                                    <h3 className="font-medium text-white">Handtekening</h3>
                                    <div className="flex items-center gap-2">
                                        <Button variant="outline" size="sm" onClick={clearSignature} className="text-gray-400 hover:text-white">
                                            Wissen
                                        </Button>
                                    </div>
                                </div>
                                <div className="rounded-lg border-2 border-dashed border-gray-600 bg-white">
                                    <SignatureCanvas
                                        ref={signatureRef}
                                        canvasProps={{
                                            className: 'w-full h-48',
                                        }}
                                        onEnd={handleSignatureChange}
                                        backgroundColor="transparent"
                                        penColor="black"
                                    />
                                </div>
                                {!isSignatureValid && <p className="text-sm text-red-400">Teken hierboven om door te gaan</p>}
                            </div>

                            {/* Terms */}
                            <div className="rounded-lg bg-[#09090b] p-4">
                                <h4 className="mb-2 font-medium text-white">Bevestiging</h4>
                                <p className="text-sm text-gray-400">Door te tekenen bevestigt u dat u:</p>
                                <ul className="mt-2 space-y-1 text-sm text-gray-400">
                                    <li>• Het voorstel volledig heeft gelezen en begrepen</li>
                                    <li>• Akkoord gaat met de beschreven functionaliteiten en specificaties</li>
                                    <li>• Bevestigt dat dit overeenkomt met wat we hebben besproken</li>
                                </ul>
                            </div>

                            {/* Action Buttons */}
                            <div className="flex gap-3">
                                <Button
                                    onClick={closeSignatureModal}
                                    variant="outline"
                                    className="flex-1 border-[hsla(0,0%,100%,.1)] text-gray-300 hover:bg-[#18181b] hover:text-white"
                                >
                                    Annuleren
                                </Button>
                                <Button
                                    onClick={handleFinalApproval}
                                    disabled={!isSignatureValid || isLoading}
                                    className="flex-1 bg-[#10B981] text-white hover:bg-[#059669] disabled:opacity-50"
                                >
                                    {isLoading ? (
                                        <>
                                            <div className="mr-2 inline-block h-4 w-4 animate-spin rounded-full border-b-2 border-white"></div>
                                            Verwerken...
                                        </>
                                    ) : (
                                        <>
                                            <CheckCircle className="mr-2 h-4 w-4" />
                                            Voorstel Definitief Accepteren
                                        </>
                                    )}
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </>
    );
}
