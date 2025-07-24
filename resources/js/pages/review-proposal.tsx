import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { Head } from '@inertiajs/react';
import { CheckCircle, Clock, Download, Eye, User, XCircle } from 'lucide-react';
import { useState } from 'react';

export default function ReviewProposal() {
    const [isLoading, setIsLoading] = useState(false);

    // Mock data - replace with actual data from props
    const proposalData = {
        title: 'AI-Generated Proposal',
        status: 'pending',
        createdAt: '2024-01-15',
        clientName: 'John Doe',
        pdfUrl: '#', // Replace with actual PDF URL
        summary: 'This proposal has been generated based on your requirements and includes detailed recommendations for your project.',
    };

    const handleAccept = () => {
        setIsLoading(true);
        // TODO: Implement accept logic
        setTimeout(() => setIsLoading(false), 1000);
    };

    const handleReject = () => {
        setIsLoading(true);
        // TODO: Implement reject logic
        setTimeout(() => setIsLoading(false), 1000);
    };

    const handleDownload = () => {
        // TODO: Implement download logic
        console.log('Downloading PDF...');
    };

    return (
        <>
            <Head title="Review Proposal" />

            <div className="min-h-screen bg-[#09090b]">
                <div className="container mx-auto max-w-7xl px-4 py-8">
                    {/* Header Section */}
                    <div className="mb-8">
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h1 className="text-3xl font-bold text-white">Review Your Proposal</h1>
                                <p className="mt-2 text-gray-400">Please review the AI-generated proposal below and take action</p>
                            </div>

                            <div className="flex items-center gap-2">
                                <Badge className="flex items-center gap-1 border-[hsla(0,0%,100%,.1)] bg-[#18181b] text-gray-300">
                                    <Clock className="h-3 w-3" />
                                    {proposalData.status === 'pending' ? 'Pending Review' : 'Reviewed'}
                                </Badge>
                            </div>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-8 lg:grid-cols-3">
                        {/* Main Content - PDF Viewer */}
                        <div className="lg:col-span-2">
                            <Card className="h-full border-0 bg-[#18181b]">
                                <CardHeader className="border-b border-[hsla(0,0%,100%,.1)]">
                                    <div className="flex items-center justify-between">
                                        <CardTitle className="flex items-center gap-2 text-white">
                                            <Eye className="h-5 w-5 text-gray-400" />
                                            Proposal Preview
                                        </CardTitle>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={handleDownload}
                                            className="flex items-center gap-2 border-[hsla(0,0%,100%,.1)] text-gray-300 hover:bg-[#18181b] hover:text-white"
                                        >
                                            <Download className="h-4 w-4" />
                                            Download PDF
                                        </Button>
                                    </div>
                                </CardHeader>
                                <CardContent className="p-6">
                                    {/* PDF Viewer Placeholder */}
                                    <div className="flex h-96 items-center justify-center rounded-lg border border-[hsla(0,0%,100%,.1)] bg-[#09090b]">
                                        <div className="text-center">
                                            <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-[#18181b]">
                                                <Eye className="h-8 w-8 text-gray-400" />
                                            </div>
                                            <h3 className="mb-2 text-lg font-semibold text-gray-300">PDF Preview</h3>
                                            <p className="text-sm text-gray-500">Your AI-generated proposal will appear here</p>
                                        </div>
                                    </div>

                                    {/* PDF Navigation Controls */}
                                    <div className="mt-4 flex items-center justify-between rounded-lg border border-[hsla(0,0%,100%,.1)] bg-[#09090b] p-4">
                                        <div className="flex items-center gap-2 text-sm text-gray-400">
                                            <span>Page 1 of 1</span>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                className="border-[hsla(0,0%,100%,.1)] text-gray-300 hover:bg-[#18181b] hover:text-white"
                                            >
                                                Previous
                                            </Button>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                className="border-[hsla(0,0%,100%,.1)] text-gray-300 hover:bg-[#18181b] hover:text-white"
                                            >
                                                Next
                                            </Button>
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>
                        </div>

                        {/* Sidebar - Action Panel */}
                        <div className="space-y-6">
                            {/* Proposal Info */}
                            <Card className="border-0 bg-[#18181b]">
                                <CardHeader className="border-b border-[hsla(0,0%,100%,.1)]">
                                    <CardTitle className="text-lg text-white">Proposal Details</CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-4 p-6">
                                    <div className="flex items-center gap-3">
                                        <User className="h-4 w-4 text-gray-400" />
                                        <div>
                                            <p className="text-sm font-medium text-gray-300">Client</p>
                                            <p className="text-sm text-gray-400">{proposalData.clientName}</p>
                                        </div>
                                    </div>

                                    <div className="flex items-center gap-3">
                                        <Clock className="h-4 w-4 text-gray-400" />
                                        <div>
                                            <p className="text-sm font-medium text-gray-300">Created</p>
                                            <p className="text-sm text-gray-400">{proposalData.createdAt}</p>
                                        </div>
                                    </div>

                                    <Separator className="bg-[hsla(0,0%,100%,.1)]" />

                                    <div>
                                        <p className="mb-2 text-sm font-medium text-gray-300">Summary</p>
                                        <p className="text-sm text-gray-400">{proposalData.summary}</p>
                                    </div>
                                </CardContent>
                            </Card>

                            {/* Action Buttons */}
                            <Card className="border-0 bg-[#18181b]">
                                <CardHeader className="border-b border-[hsla(0,0%,100%,.1)]">
                                    <CardTitle className="text-lg text-white">Take Action</CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-4 p-6">
                                    <div className="space-y-3">
                                        <Button
                                            onClick={handleAccept}
                                            disabled={isLoading}
                                            className="flex w-full items-center gap-2 bg-[#10B981] text-white hover:bg-[#059669]"
                                            size="lg"
                                        >
                                            <CheckCircle className="h-5 w-5" />
                                            Accept Proposal
                                        </Button>

                                        <Button
                                            onClick={handleReject}
                                            disabled={isLoading}
                                            className="flex w-full items-center gap-2 bg-[#EF4444] text-white hover:bg-[#DC2626]"
                                            size="lg"
                                        >
                                            <XCircle className="h-5 w-5" />
                                            Reject Proposal
                                        </Button>
                                    </div>

                                    {isLoading && (
                                        <div className="py-2 text-center">
                                            <div className="inline-block h-4 w-4 animate-spin rounded-full border-b-2 border-gray-400"></div>
                                            <span className="ml-2 text-sm text-gray-400">Processing...</span>
                                        </div>
                                    )}

                                    <div className="text-center text-xs text-gray-500">
                                        By accepting, you agree to the terms and conditions outlined in the proposal.
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
