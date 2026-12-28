<?php

namespace App\Enums;

enum DocumentType: string
{
    case Contract = 'contract';
    case Quote = 'quote';
    case Proposal = 'proposal';
    case TechnicalReport = 'technical_report';
    case Agreement = 'agreement';
    case HostingDocument = 'hosting_document';
    case DomainDocument = 'domain_document';
    case MaintenanceReport = 'maintenance_report';
    case Other = 'other';
}
